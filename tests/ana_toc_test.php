<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/inc/autoload.php';
use GlpiPlugin\G4freportsana\Ana\DocxExporter;
use GlpiPlugin\G4freportsana\Ana\OfficePackage;
$metrics = [];
for ($i=1; $i<=10; $i++) {
    $metrics[] = ['id'=>'IPS'.$i, 'label'=>'Indicador de teste '.$i, 'value_kind'=>'percent_ratio',
        'unit'=>'percent', 'status'=>'provisional', 'numerator'=>1,'denominator'=>1,'value'=>100,
        'target'=>98, 'evidence_complete'=>true, 'children'=>[], 'unresolved_ids'=>[], 'method'=>'Teste'];
}
$snapshot = [
    'period'=>['month'=>'2026-10', 'label'=>'Outubro 2026'],
    'input'=>['report_title'=>'Relatório de teste ANA'],
    'metrics'=>$metrics, 'totals'=>['tickets'=>0, 'incidents'=>0, 'requests'=>0],
    'tickets'=>[], 'financial'=>[], 'external_evidence'=>[],
];
$parts = OfficePackage::read((new DocxExporter())->toBinary($snapshot));
$doc = $parts['word/document.xml'];
$settings = $parts['word/settings.xml'];
function checkTOC(bool $condition, string $reason): void {
    if (!$condition) throw new RuntimeException($reason);
}
checkTOC(str_contains($doc, 'TOC \o "1-2" \h \z \u'), 'Missing native TOC field');
checkTOC(str_contains($settings, '<w:updateFields w:val="true"/>'), 'Missing automatic update flag');
checkTOC(substr_count($doc, '<w:fldChar w:fldCharType="begin" w:dirty="true"/>') >= 23, 'Page fields must request update');
checkTOC(str_contains($doc, 'autorize a atualização dos campos'), 'User-facing refresh instruction absent');
checkTOC(!class_exists('GlpiPlugin\\G4freportsana\\Ana\\TocPaginator', false), 'External renderer must not be invoked');
checkTOC(substr_count($doc, '<w:bookmarkStart') >= 20, 'Insufficient heading bookmarks');
checkTOC(substr_count($doc, ' PAGEREF G4F_ANA_TOC_') === substr_count($doc, '<w:bookmarkStart'), 'TOC and bookmarks mismatch');
checkTOC(substr_count($doc, '<w:pageBreakBefore') >= 3, 'Cover, TOC and IPS sections not separated');
checkTOC(strpos($doc, 'SUMÁRIO') < strpos($doc, '1 Apresentação e composição financeira'), 'TOC not before chapter 1');
checkTOC(str_contains($doc, '<w:tab w:val="right" w:leader="dot"'), 'Missing dotted tab leaders');
checkTOC(str_contains($parts['word/styles.xml'], 'w:styleId="TOC2"'), 'Missing level 2 TOC style');
checkTOC(isset($parts['word/media/ana_logo.jpg']), 'ANA cover logo absent from exported document');
checkTOC(str_contains($doc, 'rIdANALogo'), 'ANA brand image relationship not referenced');
checkTOC(str_contains($doc, 'Chamados por prioridade'), 'Contractual priority section missing');
checkTOC(str_contains($doc, 'Cálculo da Regra Contratual (Limite de 70%)'), '70% cap narrative absent');
checkTOC(str_contains($doc, '2.1 Resumo de chamados'), 'Contractual call summary missing');
checkTOC(str_contains($doc, '2.2 Atendimento telefônico'), 'Phone section not renumbered');
checkTOC(str_contains($doc, '4 Requisições de Mudança'), 'Change chapter absent');
checkTOC(str_contains($doc, '5 Penalidades por Termos de Serviço'), 'TRS chapter absent');
checkTOC(str_contains($doc, '6 Proposta de melhoria contínua'), 'Continuous improvement chapter absent');
checkTOC(str_contains($doc, '7 Aprovação'), 'Approval chapter absent');
checkTOC(str_contains($doc, 'O presente relatório consolida as evidências'), 'Contractual opening prose absent');
checkTOC(!str_contains($doc, 'Apuração incompleta ou provisória'), 'Old financial wording remains');
checkTOC(OfficePackage::status(['id'=>'IPS7','status'=>'pending','value'=>null])==='Pendente de informação', 'Cannot invent IPS7 100%');
checkTOC(OfficePackage::status(['id'=>'IPS7','status'=>'met','value'=>100,'evidence_complete'=>true])==='Apurado', 'Confirmed IPS7 must display Apurado');
checkTOC(OfficePackage::metricValue(['id'=>'IPS9','status'=>'met','value'=>1,'evidence_complete'=>true,'unit'=>'compliance'])==='100,00%', 'Documented IPS9 compliance must display 100%');
echo "OK: TOC on page 2, real chapters, bookmarks, page references, update fields\n";
