<?php

namespace GlpiPlugin\G4freportsana\Ana;

/** Resolve cached TOC page numbers without rewriting charts and styles in DOCX. */
final class TocPaginator
{
    public static function populate(string $binary): string
    {
        $script = dirname(__DIR__, 2) . '/tools/ana_toc_pages.py';
        if (!is_file($script) || !is_executable('/usr/bin/python3') || !function_exists('proc_open')) {
            // Retain Word's native editable TOC when the optional renderer is absent.
            return $binary;
        }
        $source = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/g4f_ana_toc_' . bin2hex(random_bytes(12)) . '.docx';
        if (file_put_contents($source, $binary, LOCK_EX) === false) return $binary;
        @chmod($source, 0600);
        try {
            $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $process = @proc_open(['/usr/bin/python3', $script, $source], $spec, $pipes);
            if (!is_resource($process)) return $binary;
            fclose($pipes[0]);
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);
            $stdout = '';
            $stderr = '';
            $deadline = microtime(true) + 25;
            while (true) {
                $stdout .= stream_get_contents($pipes[1]);
                $stderr .= stream_get_contents($pipes[2]);
                $status = proc_get_status($process);
                if (!$status['running']) {
                    $exitCode = (int)$status['exitcode'];
                    break;
                }
                if (microtime(true) >= $deadline) {
                    proc_terminate($process);
                    $exitCode = -1;
                    break;
                }
                usleep(100000);
            }
            $stdout .= stream_get_contents($pipes[1]);
            $stderr .= stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
            if ($exitCode !== 0) {
                error_log('[g4freportsana] Falha ao preencher sumário: ' . substr(trim($stderr), 0, 320));
                return $binary;
            }
            $pages = json_decode(trim($stdout), true);
            if (!is_array($pages) || !array_is_list($pages) || !$pages) return $binary;
            $files = OfficePackage::read($binary);
            $document = $files['word/document.xml'] ?? '';
            if (substr_count($document, ' PAGEREF G4F_ANA_TOC_') !== count($pages)) return $binary;
            foreach ($pages as $index => $number) {
                if (!is_int($number) || $number < 1 || $number > 10000) return $binary;
                $key = ' PAGEREF G4F_ANA_TOC_' . ($index + 1)
                    . ' \h </w:instrText></w:r><w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>—</w:t>';
                if (substr_count($document, $key) !== 1) return $binary;
            }
            foreach ($pages as $index => $number) {
                $key = ' PAGEREF G4F_ANA_TOC_' . ($index + 1)
                    . ' \h </w:instrText></w:r><w:r><w:fldChar w:fldCharType="separate"/></w:r><w:r><w:t>—</w:t>';
                $document = str_replace($key, str_replace('<w:t>—</w:t>', '<w:t>' . $number . '</w:t>', $key), $document);
            }
            $files['word/document.xml'] = $document;
            return OfficePackage::write($files);
        } finally {
            @unlink($source);
        }
    }
}
