<?php
namespace GlpiPlugin\G4freportsana\Ana;

/**
 * ANA 006/2025 narrative blocks adapted from the delivered October 2026 report.
 * General contractual prose is stable; outcomes come only from the current
 * snapshot, never from copying the historical October values or justifications.
 */
final class AnaNarrative
{
    private static function month(array $s): string
    {
        // Prefer the canonical YYYY-MM competence code because its label can
        // arrive as "2026-11". The code is only used for presentation here.
        $month = (string)($s['period']['month'] ?? '');
        $names = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
            'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        if (preg_match('/^(\\d{4})-(0[1-9]|1[0-2])$/D', $month, $parts)) {
            return $names[(int)$parts[2]] . ' de ' . $parts[1];
        }
        $label = trim((string)($s['period']['label'] ?? ''));
        if (preg_match('/^(\\d{4})-(0[1-9]|1[0-2])$/D', $label, $parts)) {
            return $names[(int)$parts[2]] . ' de ' . $parts[1];
        }
        return $label !== '' ? $label : ($month !== '' ? $month : 'competência selecionada');
    }

    private static function count($value): string
    {
        return OfficePackage::number($value);
    }

    public static function introduction(array $s): array
    {
        return [
            'O presente relatório consolida as evidências e registros da execução dos serviços prestados no mês de '
                . self::month($s) . ', em conformidade com o Contrato nº 006/2025. Nele são demonstrados os resultados obtidos '
                . 'em relação aos indicadores pactuados, assegurando transparência no acompanhamento e na fiscalização contratual.',
            'O Contrato nº 006/2025 tem por objeto a contratação de solução de tecnologia da informação para a execução '
                . 'dos Serviços de Operação de Infraestrutura e Atendimento a Usuários de Tecnologia da Informação e '
                . 'Comunicação (TIC), com modelo de pagamento fixo mensal, condicionado ao atendimento dos Níveis '
                . 'Mínimos de Serviços Exigidos (NMSEs), conforme estabelecido no Edital do Pregão Eletrônico nº '
                . '05/ANA/2025 e seus respectivos anexos, os quais integram este Termo de Contrato para todos os fins, '
                . 'independentemente de transcrição.'
        ];
    }

    public static function summary(array $s): array
    {
        $total = count($s['tickets'] ?? []);
        $incidents = count(array_filter($s['tickets'] ?? [], static fn($t) => (int)($t['type'] ?? 0) === 1));
        $requests = count(array_filter($s['tickets'] ?? [], static fn($t) => (int)($t['type'] ?? 0) === 2));
        $month = (string)($s['period']['month'] ?? '');
        $range = 'competência de ' . self::month($s);
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
            if ($date) $range = 'período de 01/' . $date->format('m/Y') . ' a ' . $date->format('t/m/Y');
        }
        return [
            'A apuração utiliza os registros do GLPI com fechamento no ' . $range
                . ', inclusive chamados abertos anteriormente, para avaliação dos Níveis Mínimos de Serviços Exigidos (NMSEs).',
            'A base do período reúne ' . self::count($total) . ' chamados, distribuídos entre '
                . self::count($incidents) . ' incidentes e ' . self::count($requests) . ' requisições.',
            'A proporção de chamados P1 e P2 é verificada em relação ao limite de 70% referido na cláusula 2.13 do contrato.'
        ];
    }

    public static function metric(array $m, array $s): array
    {
        $id = (string)($m['id'] ?? '');
        $month = self::month($s);
        $value = $m['value'] ?? null;
        $result = OfficePackage::metricValue($m);
        $target = OfficePackage::metricValue($m, 'target');
        $valid = $value !== null && is_numeric($value);
        if ($id === 'IPS1') {
            if (!$valid) return ['O indicador de satisfação dos usuários não dispõe de dados suficientes para uma conclusão nesta competência.'];
            $responses = self::count($m['denominator'] ?? null);
            $rate = OfficePackage::percent($m['response_rate_percent'] ?? null);
            return [
                'No mês de ' . $month . ', foram registradas ' . $responses . ' respostas válidas de avaliação dos usuários, '
                    . 'resultando em média geral de satisfação de ' . $result . ' em uma escala de 1 a 5. '
                    . 'A meta contratual é de ' . $target . ', com taxa de resposta de ' . $rate . '.',
                ((float)$value >= (float)($m['target'] ?? 0)
                    ? 'O resultado evidencia que a satisfação dos usuários permaneceu acima do nível mínimo estabelecido contratualmente.'
                    : 'O resultado ficou abaixo do nível mínimo contratual e exige análise das manifestações recebidas e plano de melhoria.')
                    . ' A operação deverá manter o monitoramento da resolutividade, dos tempos de resposta e da experiência dos usuários.'
            ];
        }
        if ($id === 'IPS2') {
            if (!$valid) return ['O início de tratamento no prazo permanece pendente de dados suficientes para avaliação.'];
            $onTime = self::count($m['numerator'] ?? null);
            $base = self::count($m['denominator'] ?? null);
            $met = (float)$value >= (float)($m['target'] ?? 98);
            return [
                'O indicador IPS2 monitora o tempo de início de tratamento de incidentes e requisições. '
                    . 'Na competência de ' . $month . ', ' . $onTime . ' dos ' . $base
                    . ' chamados avaliáveis tiveram início de tratamento no prazo, resultando em '
                    . $result . ', frente à meta de ' . $target . '.',
                $met
                    ? 'O resultado atingiu a meta contratual. A equipe deverá manter o acompanhamento contínuo dos prazos e dos fluxos de triagem.'
                    : 'O resultado permaneceu abaixo da meta contratual. A justificativa operacional, eventuais solicitações de abono '
                        . 'ou não aplicação de glosa e as ações corretivas devem ser documentadas e submetidas à fiscalização; '
                        . 'não se presume aprovação de justificativas ou isenção de penalidade.'
            ];
        }
        if ($id === 'IPS3' || $id === 'IPS4') {
            $type = $id === 'IPS3' ? 'incidentes' : 'requisições';
            $sentences = [];
            foreach ($m['children'] ?? [] as $child) {
                $priority = (string)($child['priority'] ?? '');
                $den = $child['denominator'] ?? null;
                $num = $child['numerator'] ?? null;
                if ($den === null || (int)$den === 0) {
                    $sentences[] = 'Na prioridade ' . $priority . ', não foram registradas ocorrências avaliáveis';
                } else {
                    $sentences[] = 'Na prioridade ' . $priority . ', ' . self::count($num)
                        . ' de ' . self::count($den) . ' ' . $type . ' foram concluídos no prazo ('
                        . OfficePackage::metricValue($child) . ')';
                }
            }
            return [
                'Em ' . $month . ', o indicador ' . $id . ' avaliou a resolução de ' . $type
                    . ' por prioridade contratual, comparando o tempo efetivo com os prazos definidos para P1, P2 e P3.',
                implode('. ', $sentences) . '.',
                'A meta contratual mínima do indicador é de ' . $target
                    . ' para cada prioridade com ocorrências avaliáveis. As bases e os resultados estão discriminados na tabela acima.'
            ];
        }
        if ($id === 'IPS5') {
            if (!$valid) return ['A apuração dos chamados sem reabertura depende da confirmação dos históricos de solução e reabertura.'];
            return [
                'Durante ' . $month . ', foram considerados ' . self::count($m['denominator'] ?? null)
                    . ' chamados fechados com solução e histórico verificável. Desse total, '
                    . self::count($m['numerator'] ?? null) . ' não apresentaram reabertura, resultando em '
                    . $result . ', diante da meta contratual de ' . $target . '.',
                'A contratada mantém a revisão dos registros, das soluções aplicadas e da base de conhecimento, '
                    . 'com foco na prevenção de retrabalho e na eficácia dos atendimentos.'
            ];
        }
        if ($id === 'IPS6') {
            if (!$valid) return ['O indicador de atendimento das chamadas encaminhadas não possui base suficiente para apuração conclusiva.'];
            $excluded = (int)($s['totals']['calls_short_unanswered_excluded'] ?? 0);
            return [
                'A apuração telefônica de ' . $month . ' considerou ' . self::count($m['denominator'] ?? null)
                    . ' chamadas encaminhadas e ' . self::count($m['numerator'] ?? null)
                    . ' atendidas, com resultado de ' . $result . ', ante a meta de ' . $target . '.',
                'Foram identificadas ' . self::count($excluded)
                    . ' ligações não atendidas ou abandonadas com espera de até quatro segundos, excluídas conforme o critério de apuração adotado. '
                    . 'As evidências individuais e possíveis exceções devem permanecer disponíveis para fiscalização.'
            ];
        }
        if ($id === 'IPS7' || $id === 'IPS8') {
            $kind = $id === 'IPS7' ? 'críticos' : 'essenciais';
            if (!$valid) return [
                'A disponibilidade dos serviços ' . $kind . ' em ' . $month
                    . ' está pendente das evidências de monitoramento, janelas de operação e eventuais indisponibilidades. '
                    . 'A meta contratual é de ' . $target . '; não é possível afirmar 100% de disponibilidade sem comprovação.'
            ];
            return [
                'No mês de ' . $month . ', a apuração dos serviços ' . $kind . ' resultou em '
                    . $result . ', frente à meta contratual de ' . $target . '.',
                'O resultado considera as janelas e os registros de monitoramento apresentados na medição. '
                    . 'Interrupções, exclusões e ocorrências devem estar respaldadas por evidências e validações aplicáveis.'
            ];
        }
        if ($id === 'IPS9') {
            if (!$valid) return [
                'A avaliação da implementação dos controles acordados depende dos registros de execução, '
                    . 'dos prazos aplicáveis e das referências de aceite pela fiscalização. '
                    . 'A operação do GLPI como ferramenta ITSM, por si só, não comprova o cumprimento integral de todos os controles.'
            ];
            return [
                'A apuração de ' . $month . ' dos controles acordados apresentou '
                    . $result . '. O resultado está vinculado às evidências de execução e aos aceites documentados '
                    . 'para os controles aplicáveis ao escopo da competência.',
                'A utilização da solução ITSM baseada no GLPI oferece rastreabilidade, categorização e histórico das demandas, '
                    . 'apoiando a gestão de incidentes, requisições e ativos conforme práticas de gerenciamento de serviços.'
            ];
        }
        if ($id === 'IPS10') {
            return [
                $valid ? 'A disponibilidade do SIEM na competência de ' . $month . ' foi apurada em '
                    . $result . ', frente à meta de ' . $target . '.'
                    : 'A disponibilidade do SIEM permanece sem resultado demonstrado nesta extração. '
                    . 'A eventual desativação ou redução de escopo exige documentação formal e avaliação da fiscalização, '
                    . 'sem presumir cumprimento ou inaplicabilidade do indicador.'
            ];
        }
        return [];
    }

    public static function changeRequests(array $s, string $custom = ''): array
    {
        if (trim($custom) !== '') return [$custom];
        return [
            'As Requisições de Mudança (RDMs) devem ser registradas e executadas conforme o processo contratual '
                . 'e as autorizações da contratante, nos termos do Anexo IV do Contrato nº 006/2025.',
            'Não foi disponibilizado nesta extração um quantitativo validado de RDMs para ' . self::month($s)
                . '. A inexistência de solicitações somente poderá ser afirmada mediante conferência dos respectivos registros.'
        ];
    }

    public static function penalties(array $s, string $custom = ''): array
    {
        $text = [
            'Conforme estabelecido na Tabela 7 do Anexo IV – Níveis Mínimos de Serviço Exigidos (NMSEs), '
                . 'fazem parte do contrato os Termos de Serviço (TRS), sujeitos à aplicação de penalizações '
                . 'em caso de descumprimento de obrigações operacionais ou técnicas.',
            'Os Indicadores de Prestação de Serviço (IPS) da competência de ' . self::month($s)
                . ' estão apresentados no painel consolidado. Eventuais penalidades por TRS, '
                . 'abonos e glosas dependem de apuração documentada e manifestação da fiscalização.'
        ];
        if (trim($custom) !== '') $text[] = $custom;
        return $text;
    }

    public static function improvements(array $s, string $custom = ''): array
    {
        $text = [
            'Conforme o Anexo IV do contrato, o ciclo de melhoria contínua está relacionado à evolução '
                . 'dos processos operacionais, à análise dos indicadores de desempenho e à identificação de oportunidades de aprimoramento.',
            'As propostas de melhoria devem ser discutidas com a fiscalização, observando as demandas recorrentes, '
                . 'os resultados consolidados e o estágio de maturidade da operação.'
        ];
        if (trim($custom) !== '') $text[] = $custom;
        return $text;
    }

    public static function approval(array $s): array
    {
        return [
            'A G4F Soluções Corporativas Ltda. apresenta este relatório das atividades e dos indicadores de '
                . self::month($s) . ' à Agência Nacional de Águas e Saneamento Básico (ANA), '
                . 'para análise e validação pela fiscalização do Contrato nº 006/2025.',
            'As justificativas, evidências complementares e eventuais penalidades ou exclusões '
                . 'permanecem sujeitas à avaliação da fiscalização.'
        ];
    }
}
