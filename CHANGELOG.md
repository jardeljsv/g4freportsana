## 2.0.13 — 2026-12-02

- Corrige a apresentação textual da competência: "2026-11" passa a ser "novembro de 2026" nos parágrafos gerados pelo Word.
- Utiliza o código de competência do relatório para formatar o nome do mês em português; aceita também apenas o label "YYYY-MM".
- Não altera critérios, datas ou cálculos da extração, conexões nem API do GLPI.

## 2.0.12 — 2026-12-02

- Restaura os textos descritivos do relatório mensal da ANA a partir do PDF de outubro/2026 fornecido como referência: introdução contratual, resumo operacional e análise de IPS1 a IPS10.
- Atualiza dinamicamente competência, quantidades, percentuais, metas e conclusões com base na extração; evita repetir resultados ou justificativas históricas de outubro.
- Reorganiza os capítulos conforme o modelo entregue: 2.1 Resumo de chamados, 4 Requisições de Mudança, 5 Penalidades por Termos de Serviço, 6 Proposta de melhoria contínua e 7 Aprovação.
- Move o detalhamento das reaberturas para o bloco IPS5; mantém gráfico geral P1/P2/P3, regra dos 70%, telefonia, marca ANA e sumário automático do Word.
- Justificativas operacionais específicas e afirmações sem evidência (como ausência de RDMs ou 100% de disponibilidade) não são inventadas. Os campos de narrativa/evidência informados no relatório continuam sendo utilizados.
- Sem alterações de banco, senhas, API ou credenciais existentes.

## 2.0.11 — 2026-12-02

- Mantém sumário nativo Word (TOC e PAGEREF), com atualização solicitada na abertura.
- Remove o cálculo de páginas baseado em LibreOffice/UNO: nenhuma dependência extra no pod IBM/OpenShift.
- Marca os campos de número de página como pendentes de atualização e inclui uma instrução no próprio sumário.
- Preserva capa ANA, gráficos, regra de 70%, demais exportações e configurações existentes.

## 2.0.10 — 2026-12-02

- Preenche os números de página do sumário do Word na exportação quando LibreOffice, python3-uno e proc_open estiverem disponíveis no servidor.
- Uma cópia temporária é paginada localmente pelo LibreOffice; o DOCX original é preservado e recebe apenas os números em cache dos campos PAGEREF.
- Mantém sumário nativo atualizável pelo Word, capa ANA, gráficos, cálculos contratuais, conexões e demais melhorias da versão 2.0.9.
- Sem o renderizador opcional, o DOCX continua sendo exportado normalmente, com campos do sumário atualizáveis pelo Word; falhas são registradas no log PHP.

## 2.0.9 — 2026-12-02

- Capa Word com logo ANA centralizado, extraído da imagem de referência fornecida, preservando o papel timbrado G4F.
- Gráfico horizontal nativo e editável de chamados por prioridade contratual P1/P2/P3.
- Demonstrativo contratual do teto de 70% com limites, percentuais e excedente a partir dos chamados incluídos na competência.
- Reorganiza o capítulo 2 com prioridades em 2.1, telefonia em 2.2, distribuição temporal em 2.3 e mapas com numeração.
- Substitui a expressão financeira "Apuração incompleta ou provisória" por "Apurado" no Word, sem alterar cálculos ou evidências financeiras pendentes.
- IPS7, IPS8 e IPS9 exibem "Apurado" somente com evidências válidas e resultado confirmado; IPS9 completamente cumprido é apresentado como 100%. Sem dados, continuam pendentes e jamais recebem 100% fictício.
- Preserva configuração, conexões, API, regras de prioridade e filtragem das ligações até 4 segundos.

## 2.0.8 — 2026-11-24

- Acrescenta na segunda página do Word um sumário automático nativo (campo TOC) com dois níveis e pontilhado.
- Gera entradas a partir dos títulos reais e mantém referências de páginas e links para cada capítulo.
- Solicita a atualização de campos no Microsoft Word ao abrir o documento; números de página dependem da paginação do editor.
- Preserva modelo timbrado, métricas, anexos, configurações e filtros de telefonia da v2.0.7.

## 2.0.7 — 2026-11-24

- Exclui do cálculo de telefonia e IPS6 as ligações não atendidas/abandonadas com espera conhecida de 0 a 4 segundos, inclusive; aguarda a consolidação entre filas antes do filtro.
- Preserva chamadas excluídas e o motivo na auditoria JSON e na planilha Excel; adiciona total de exclusões ao resumo Word/Excel.
- Chamadas atendidas rapidamente e chamadas sem tempo de espera conhecido não são excluídas automaticamente.
- A apresentação nos arquivos Word e Excel passa de "Apuração provisória" a "Apurado"; estados internos de evidência e validação permanecem inalterados.
- Mantém conexões existentes, API, escopo, prioridades e metodologia da versão 2.0.6.

## 2.0.5 — 2026-11-04

- Opção administrativa para incluir ou excluir desistências com espera inferior a 30 segundos do IPS6; inclusão mantida como padrão.
- Preservação da espera das ligações não atendidas e consolidação da espera entre passagens pelo mesmo identificador.
- Desistências, abandonos e abandonos sem tempo de espera identificado apresentados separadamente; chamadas excluídas do indicador permanecem na base operacional.
- Critério de participação preservado na extração e nas exportações; registros históricos não são recalculados pela configuração atual.
- Contagem de desistências da própria fonte para apuração com totais externos; ausência de contagem não é convertida em zero.

## 2.0.4 — 2026-11-04

- Corrige os totais financeiros indisponíveis e a evidência de numerador de IPS3/IPS4 no Excel.
- Separa aceite de soluções e ausência de registro de solução.
- Remove conteúdo de modelo vazio, mensagens internas e repetição nas exportações e na interface.
- Preserva o conteúdo de relatórios salvos ao aplicar a apresentação revisada.
- Identifica o armazenamento temporal da telefonia por metadados nativos e aceita datas de calendário em campos de texto.
- Mantém a compatibilidade GLPI 11/12, controles de acesso, segurança nativa e limites de leitura.

# Histórico

## 2.0.3 — 30/10/2026

- Separação da descoberta e da inicialização: setup.php retorna metadados sem carregar helpers, autoloaders ou classes de configuração/menu.
- Dependências carregadas pelo callback de inicialização, após o carregador nativo do GLPI.
- Regressão de metadados sem aplicação GLPI e teste de descoberta com Composer e autoloader legado reais.
- Verificador CLI de metadados e integridade, somente leitura e sem inicialização do GLPI.
- Regras ANA, SQL, hooks, identidade, segurança GLPI12, interface e exportadores preservados.
- Não foi reproduzida a ausência observada no servidor; a revisão elimina uma dependência prematura comprovada sem alegar causa confirmada.

## 2.0.2 — 29/10/2026

- Compatibilidade revisada contra o código e o esquema oficiais do GLPI 12.0.1, mantendo suporte ao GLPI 11; limite superior exclusivo GLPI 13.
- Proteção nativa de requisições do GLPI 12, sem invocar a API de tokens obsoleta; tokens preservados no GLPI 11.
- Confirmação de identidade nativa para configuração, diagnósticos e alterações administrativas; recuperação AJAX sem perda dos campos em edição.
- Template 202 e metadados de versão consistentes; atualização preserva configurações e credenciais.
- 105 campos em 16 tabelas conferidos; consultas, filas, cálculos ANA, regras financeiras e geradores Word/Excel preservados.
- Testes adicionais com classes reais do GLPI 12.0.1 e regressões DOM da interface, executados offline.

## 2.0.1 — 16/10/2026

- Revisão comparativa com o plugin funcional 1.8.19; estrutura GLPI, hooks, autoload e relatório profissional preservados.
- Correção do CSRF nativo GLPI 11 em requisições simultâneas e bloqueio de respostas obsoletas após alterações do mês, método ou textos.
- Correção das narrativas Word/Excel e apresentação dos ajustes que compõem o líquido financeiro.
- Aceitação estrita de frações de segundo em DATETIME telefônico e consistência da disponibilidade histórica no manifesto.
- Correção da leitura de números de teste ativos e preservação da cronologia bruta de eventos telefônicos no Excel; revisão de regras v2 exige nova geração dos rascunhos.
- Template de configuração 201 para evitar reutilização da versão anterior pelo cache Twig.
- Relatório COMPATIBILITY_AUDIT.txt com diferenças necessárias, mudanças adicionais e limites da validação.

## 2.0.0 — 16/10/2026

- Fork independente ANA a partir de G4F Reports 1.8.19, com compatibilidade direcionada ao GLPI 11.
- Dez IPS contratuais, médias e percentuais com tipos distintos e resultados separados por prioridade.
- Aquisição GLPI 11 com histórico de equipes, reaberturas e soluções; preservação de tempos zero e pendências de escopo.
- Filas exatas `ana` e `ana-transbordo`, detalhamento por evento e consolidação comprovada pelo identificador de chamada.
- Cadastro administrativo de metodologia, feriados, suspensões, prioridades, escopo, disponibilidade, controles e composição financeira.
- Medição por serviços da OS, pontos IPS/TRS, teto, PAO e arredondamentos explicitados.
- Prévia unificada, exportações Word, Excel e JSON, com evidência dos resultados e das pendências.
- Permissão contratual explícita, parâmetros de escopo administrativos e proteção dos rascunhos por proprietário.
- Consultas preparadas somente leitura, com limites de volume e execução por sessão.
- Testes com dados sanitizados das extrações fornecidas e verificação estrutural e visual dos arquivos exportados.
## 2.0.6 — 2026-11-16

- Corrige a prioridade contratual para usar a prioridade final do chamado no GLPI, incluindo atribuições por regras de negócio: 1/2=P3, 3=P2 e 4/5/6=P1.
- Preserva exceções por chamado, VIP e mapeamentos administrativos explícitos, que têm precedência sobre a correspondência padrão.
- Mantém a apuração como provisória até confirmação administrativa da metodologia e exige nova extração para refletir a correção em IPS3, IPS4 e no limite de 70%.
- Adiciona regressão para prioridade baixa no GLPI com urgência e impacto médios.
- Exclui da distribuição pública a base de testes derivada de produção e os testes de reprodução histórica dependentes dela; mantém testes sintéticos independentes.

