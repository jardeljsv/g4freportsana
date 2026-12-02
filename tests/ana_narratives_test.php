<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/inc/autoload.php';
use GlpiPlugin\G4freportsana\Ana\AnaNarrative;
use GlpiPlugin\G4freportsana\Ana\OfficePackage;
function verifyNarrative(bool $ok, string $why): void {
    if (!$ok) throw new RuntimeException($why);
}
$s = [
    'period'=>['month'=>'2026-11','label'=>'novembro de 2026'],
    'tickets'=>[
        ['id'=>1,'type'=>1,'priority_contract'=>'P2'],
        ['id'=>2,'type'=>2,'priority_contract'=>'P3']
    ],
    'totals'=>['calls_short_unanswered_excluded'=>3]
];
$intro = implode("\n", AnaNarrative::introduction($s));
verifyNarrative(str_contains($intro,'novembro de 2026'), 'Month not updated');
$raw = $s;
$raw['period']['label'] = '2026-11';
$rawIntro = implode("\n", AnaNarrative::introduction($raw));
verifyNarrative(str_contains($rawIntro, 'novembro de 2026'), 'Raw YYYY-MM not formatted');
verifyNarrative(!str_contains($rawIntro, 'mês de 2026-11'), 'Raw YYYY-MM leaked');
unset($raw['period']['month']);
verifyNarrative(str_contains(implode("\n", AnaNarrative::introduction($raw)), 'novembro de 2026'), 'Label-only YYYY-MM not formatted');

verifyNarrative(!str_contains($intro,'outubro de 2026'), 'Historical month leaked');
verifyNarrative(str_contains($intro,'05/ANA/2025'), 'Contract source text missing');
$summary = implode("\n", AnaNarrative::summary($s));
verifyNarrative(str_contains($summary,'30/11/2026'), 'Date range incorrect');
verifyNarrative(str_contains($summary,'1 incidentes'), 'Current incident data not used');
$missing = AnaNarrative::metric(['id'=>'IPS7','value'=>null,'target'=>99.9,'unit'=>'percent'],$s);
verifyNarrative(str_contains(implode(' ',$missing),'não é possível afirmar 100%'), 'Unavailable evidence implied compliance');
$ips2 = AnaNarrative::metric(['id'=>'IPS2','value'=>96.9,'target'=>98,'unit'=>'percent','numerator'=>500,'denominator'=>516],$s);
verifyNarrative(str_contains(implode(' ',$ips2),'abaixo da meta'), 'Unmet IPS2 not disclosed');
$change = implode(' ',AnaNarrative::changeRequests($s));
verifyNarrative(str_contains($change,'Não foi disponibilizado'), 'Cannot assert no RDMs without evidence');
echo "OK: dynamic ANA narratives, contract, monthly values and guarded assertions\n";
