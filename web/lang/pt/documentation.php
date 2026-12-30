
                <!-- Print-only: Cover Page -->
                <div class="print-cover">
                    <img class="cover-logo" src="<?php echo e($logoUrl); ?>" alt="Logo">
                    <div class="cover-rule"></div>
                    <h1>Documentação da Plataforma</h1>
                    <div class="cover-edition">Governança, Risco &amp; Conformidade &bull; Gestão de Risco de Terceiros</div>
                    <div class="cover-version">Versão 3.1.0</div>
                    <div class="cover-rule-bottom"></div>
                    <div class="cover-meta">
                        <strong>Data:</strong> <?php echo date('F j, Y'); ?><br>
                        <strong>Classificação:</strong> Somente para Uso Interno<br>
                        <strong>Preparado por:</strong> Equipe de Administração GRC
                    </div>
                </div>

                <!-- Print-only: Introduction & Purpose -->
                <div class="print-intro">
                    <h2>Introdução</h2>

                    <h3>Objetivo</h3>
                    <p>Este documento fornece documentação abrangente para a Plataforma Fair TPRM &amp; GRC. Ele serve tanto como guia do usuário quanto como manual de referência para todo o pessoal envolvido em gestão de risco de terceiros, governança, avaliação de risco e operações de conformidade.</p>
                    <p>O público-alvo inclui analistas de GRC, responsáveis por conformidade, auditores, equipe de segurança de TI, equipes de compras e administradores de sistema. Quer você esteja conduzindo sua primeira avaliação de conformidade ou gerenciando um programa de auditoria contínuo, este guia fornece as instruções passo a passo de que você precisa.</p>

                    <h3>Escopo</h3>
                    <p>Esta documentação abrange os seguintes módulos e capacidades da plataforma:</p>
                    <ul>
                        <li><strong>Módulo TPRM</strong>: integração de fornecedores terceirizados, classificação por nível de risco, avaliações de segurança, análise quantitativa de risco (FAIR), pontuação de segurança externa, alertas de violação, risco de quarta parte e descoberta de Shadow SaaS</li>
                        <li><strong>Jurídico</strong>: determinação do escopo de fornecedores quanto à privacidade da Califórnia (CCPA) e Gestão do Ciclo de Vida de Contratos (CLM), da primeira minuta até a assinatura, a renovação e a rescisão</li>
                        <li><strong>Módulo GRC</strong>: avaliações de conformidade unificadas em múltiplos frameworks (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, NIST 800-171), controles internos, evidências, políticas, auditorias, registro de riscos, monitoramento contínuo e pontuação de maturidade</li>
                        <li><strong>Portal Admin</strong>: configuração do sistema, usuários e grupos, identidade visual, e-mail, logon único, integrações e IA</li>
                    </ul>

                    <h3>Como Usar Este Guia</h3>
                    <p>Este guia segue a ordem do índice. <strong>Primeiros Passos</strong> aborda a navegação, as funções de usuário e o seu primeiro login. <strong>GRC</strong> percorre uma avaliação de conformidade desde a criação até o relatório. <strong>Módulo TPRM</strong> e <strong>Integração e Compras</strong> abordam a gestão de risco de fornecedores. <strong>Jurídico</strong> aborda a CCPA e os contratos (CLM). <strong>Portal Admin</strong> aborda a administração do sistema.</p>
                    <p>Se você é novo na plataforma, comece pela seção <em>Primeiros Passos</em> e depois siga o Guia de Início Rápido GRC de cinco etapas. Cada etapa inclui instruções exatas, clique a clique.</p>

                    <h3>Convenções do Documento</h3>
                    <p>Ao longo deste documento, as seguintes convenções são utilizadas:</p>
                    <ul>
                        <li><strong>Texto em negrito</strong> indica conceitos importantes ou ênfase</li>
                        <li><code>Formatação de código</code> indica valores que você digita ou referências geradas pelo sistema</li>
                        <li>Listas de etapas numeradas indicam procedimentos sequenciais a serem seguidos em ordem</li>
                        <li>Caixas de destaque fornecem dicas, avisos e contexto importante</li>
                    </ul>
                </div>

                <!-- Print-only: Table of Contents (populated by JS) -->
                <div class="print-toc">
                    <h2>Índice</h2>
                    <div id="tocBody"></div>
                </div>

                <!-- Main content body -->
                <div class="doc-body">

                <h1>Documentação da Plataforma</h1>
                <p class="doc-subtitle">Fair TPRM &amp; GRC Platform &mdash; Version 3.1.0 &mdash; Última atualização: <?php echo date('F j, Y'); ?></p>

                <div style="margin-bottom:20px;">
                    <button class="btn-doc" id="printBtn">Baixar PDF</button>
                </div>

<!-- old doc-toc removed — print-toc above now serves as the on-screen TOC -->


<!-- ================================================================
     GETTING STARTED
     ================================================================ -->
<div class="doc-section" id="overview">
    <h2>Visão Geral da Plataforma</h2>
    <p>Esta plataforma reúne em um só lugar o risco de fornecedores, os contratos e a conformidade:</p>
    <ul>
        <li><strong>TPRM (Third Party Risk Management)</strong> &mdash; Rastreie, avalie e pontue seus fornecedores e prestadores de serviços. Entenda o risco de segurança que cada fornecedor representa para a sua organização.</li>
        <li><strong>GRC (Governance, Risk &amp; Compliance)</strong> &mdash; Gerencie frameworks de conformidade (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls e mais), responda a um único questionário unificado que abrange todos os frameworks simultaneamente, rastreie controles internos, faça upload de evidências, gerencie políticas e execute auditorias.</li>
        <li><strong>Jurídico (CCPA e CLM)</strong>: dois módulos opcionais dentro do TPRM. O módulo CCPA encontra os fornecedores que tratam informações pessoais de residentes da Califórnia e acompanha as lacunas de privacidade deles. A Gestão do Ciclo de Vida de Contratos (CLM) mantém contratos, versões, aprovações, assinaturas e renovações. Um administrador os ativa em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>. Consulte <a href="#legal-overview">A seção Jurídico</a>.</li>
    </ul>
    <p>Os administradores também têm acesso ao <strong>Portal Admin</strong> para configuração do sistema, gestão de usuários, integrações e manutenção.</p>

    <div class="callout callout-success">
        <strong>Conceito-Chave &mdash; Uma Avaliação, Vários Frameworks:</strong> O módulo GRC usa um <em>questionário de avaliação unificado</em> com 173 perguntas em 15 domínios de segurança. Quando você responde a essas perguntas uma vez, a plataforma calcula automaticamente seu percentual de conformidade em relação a cada framework suportado (SOC 2, ISO 27001, PCI DSS, etc.) &mdash; sem trabalho duplicado.
    </div>
</div>

<div class="doc-section" id="navigation">
    <h2>Navegando pela Barra Lateral</h2>
    <p>A barra lateral esquerda é sua principal ferramenta de navegação. Ela está organizada em módulos e seções recolhíveis:</p>
    <ol class="steps">
        <li>Na parte superior ficam o logotipo da sua empresa e um botão <span class="btn-label">Buscar</span>. Ele abre a caixa <strong>Ir para</strong>, que encontra qualquer página ou configuração pelo nome. Você também pode pressionar <code>/</code> ou <code>Ctrl+K</code> em qualquer lugar.</li>
        <li>Se você assina contratos pela sua empresa, em seguida vem <span class="menu-label">Assinaturas pendentes</span>, com a contagem dos contratos que aguardam você.</li>
        <li>Abaixo ficam dois cabeçalhos de módulo recolhíveis: <span class="menu-label">Módulo TPRM</span> e <span class="menu-label">Módulo GRC</span>. Clique em um cabeçalho para expandi-lo ou recolhê-lo. Seu navegador lembra quais módulos estão abertos.</li>
        <li>Dentro de cada módulo há <strong>seções</strong> recolhíveis (por exemplo, "Partes Interessadas", "Jurídico" ou "Conformidade"). Clique no título de uma seção para ver os links dentro dela. Os administradores veem uma engrenagem em alguns títulos de seção; ela abre as configurações daquela área.</li>
        <li>Na parte inferior ficam <span class="menu-label">Painel</span>, <span class="menu-label">Perfil</span>, <span class="menu-label">Documentação</span> (esta página, somente administradores) e <span class="menu-label">Administração</span> (somente administradores).</li>
    </ol>
    <p>Você vê apenas as páginas que os seus grupos permitem, portanto sua barra lateral pode ser mais curta do que as tabelas abaixo.</p>

    <h3>Estrutura da barra lateral do Módulo TPRM</h3>
    <table class="doc-table">
        <tr><th>Seção</th><th>Páginas contidas</th><th>O que contém</th></tr>
        <tr><td><strong>Violações / Alertas Cibernéticos</strong></td><td>Alertas de Violação</td><td>Sinais de violações e ameaças sobre os seus fornecedores</td></tr>
        <tr><td><strong>Partes Interessadas</strong></td><td>Integração de Fornecedores, Nova Solicitação</td><td>A lista de fornecedores e o formulário para um novo fornecedor</td></tr>
        <tr><td><strong>Revisões Anuais</strong></td><td>Revisões de Fornecedores</td><td>Fornecedores cuja revisão anual está a vencer, atrasada ou concluída</td></tr>
        <tr><td><strong>Gestão de Casos</strong></td><td>Casos Abertos, Atribuídos a Mim, Casos Encerrados, Contratos a Vencer, Tarefas Cibernéticas</td><td>Trabalho de acompanhamento sobre fornecedores, contratos prestes a vencer e a lista de tarefas da equipe de segurança cibernética</td></tr>
        <tr><td><strong>Compras</strong></td><td>Contratos, Status Cibernético</td><td>Documentos contratuais arquivados nos fornecedores e a situação de cada revisão de segurança cibernética</td></tr>
        <tr><td><strong>Jurídico</strong></td><td>Contratos (CLM), Painel de contratos, Fornecedores CCPA</td><td>Exibida somente quando um administrador ativou os módulos. Consulte <a href="#legal-overview">A seção Jurídico</a></td></tr>
        <tr><td><strong>Módulos</strong></td><td>Análise FAIR, Pontuação SRS, Risco de Quarta Parte, Busca de CVE, Subprocessadores, Shadow SaaS</td><td>Análise de risco, classificações de segurança, risco da cadeia de suprimentos e aplicativos SaaS descobertos. Mais páginas de Shadow SaaS aparecem quando o Grip está conectado</td></tr>
        <tr><td><strong>Avaliações de Fornecedores</strong></td><td>Todas as Avaliações, Pendentes, Em Andamento</td><td>Os questionários enviados aos fornecedores</td></tr>
    </table>
    <p>Um usuário cujo único grupo é Parte Interessada vê um menu mais curto: Painel, Meus Fornecedores, Tarefas de Fornecedores, Revisão Anual Obrigatória e Nova Solicitação.</p>

    <h3>Estrutura da barra lateral do Módulo GRC</h3>
    <p>Ao expandir <span class="menu-label">Módulo GRC</span>, você verá estas seções:</p>
    <table class="doc-table">
        <tr><th>Seção</th><th>Páginas contidas</th><th>O que contém</th></tr>
        <tr><td><strong>Conformidade</strong></td><td>Painel GRC, Frameworks, Controles Internos, Correlação de Frameworks</td><td>Visão geral da sua postura de conformidade, gestão de frameworks, biblioteca de controles e mapeamento entre frameworks</td></tr>
        <tr><td><strong>Evidências e Monitoramento</strong></td><td>Biblioteca de Evidências, Monitores Contínuos</td><td>Envie e gerencie evidências de conformidade; configure verificações automatizadas de conformidade</td></tr>
        <tr><td><strong>Gestão de Políticas</strong></td><td>Políticas</td><td>Crie, versione, aprove e publique políticas organizacionais</td></tr>
        <tr><td><strong>Avaliação e Auditoria</strong></td><td>Pontuação de Maturidade CSF, Questionário de Avaliação, Caixa de Tarefas, Auditorias, Registro de Riscos, Lacunas</td><td>O questionário de avaliação unificado, os painéis de maturidade, as auditorias com suas constatações, os riscos e as lacunas</td></tr>
    </table>
    <p>Para as páginas do Portal Admin, consulte <a href="#admin-pages">Como se orientar no Portal Admin</a>.</p>
</div>

<div class="doc-section" id="roles">
    <h2>Funções de Usuário &amp; Permissões</h2>
    <p>Os usuários são atribuídos a um ou mais <strong>Grupos ACL</strong> que determinam o que podem ver e fazer. Um administrador atribui grupos via <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> &rarr; botão <span class="btn-label">Groups</span>.</p>
    <table class="doc-table">
        <tr><th>Grupo</th><th>O Que Você Pode Fazer</th></tr>
        <tr><td><strong>Administrador</strong></td><td>Todos os módulos, configurações de administração e gestão de usuários. Algumas páginas são reservadas aos superadministradores, consulte <a href="#admin-super-admin">Nível de conta Superadministrador</a></td></tr>
        <tr><td><strong>Cyber TPRM</strong></td><td>Acesso total ao risco de fornecedores: criar e editar fornecedores, executar avaliações, análise FAIR, pontuação. Lê e comenta contratos. No Portal Admin: Regras de fluxo de trabalho, Construtor de modelos e Referência de campos</td></tr>
        <tr><td><strong>Cyber GRC</strong></td><td>Acesso total ao módulo GRC &mdash; gerenciar frameworks, executar avaliações, fazer upload de evidências, gerenciar políticas, executar auditorias, gerenciar riscos</td></tr>
        <tr><td><strong>GRC Contributors</strong></td><td>Acesso GRC limitado &mdash; concluir tarefas atribuídas, fornecer evidências, responder perguntas de avaliação atribuídas, e ver os planos de remediação e os riscos atribuídos a você</td></tr>
        <tr><td><strong>Auditor</strong></td><td><strong>Acesso somente leitura</strong> aos módulos TPRM e GRC &mdash; pode visualizar tudo, baixar evidências e gerar relatórios, mas não pode criar, editar ou excluir. Na página de um fornecedor, isso inclui documentos, avaliações e gestão de casos; cada download é registrado.</td></tr>
        <tr><td><strong>Compras</strong></td><td>Criar e gerenciar solicitações de integração de fornecedores, enviar documentos de fornecedores, acompanhar a revisão de segurança cibernética e registrar solicitações de contrato para o Jurídico</td></tr>
        <tr><td><strong>Jurídico</strong></td><td>O acesso de Compras aos fornecedores, além de fornecedores CCPA, envio de avaliações jurídicas e revisão das respectivas lacunas, gestão de contratos (CLM) leitura dos detalhes FAIR e SRS de um fornecedor para negociações e realização de análises FAIR de fornecedores (cada pessoa edita apenas as suas)</td></tr>
        <tr><td><strong>Signatários autorizados</strong></td><td>Somente enquanto o CLM está ativado: assinar no aplicativo os contratos pela empresa quando o Jurídico os atribui a eles. Consulte <a href="#legal-clm-signing-authorities">Signatários autorizados</a></td></tr>
        <tr><td><strong>Stakeholder</strong></td><td>Visualizar suas próprias solicitações de fornecedores e responder a tarefas atribuídas a eles. Na página de um fornecedor, eles não têm as abas Assessments, Risks, Documents nem Subprocessors.</td></tr>
        <tr><td><strong>Posture Management</strong></td><td>Somente enquanto o Grip estiver conectado: ver o <strong>Gerenciamento de postura</strong> e o <strong>ITDR</strong> do Shadow SaaS para os tenants SaaS conectados que um administrador conceder, e <strong>solicitar</strong> isenções para suas ocorrências. Veja <a href="#posture-management-role">Função de Gerenciamento de Postura</a>.</td></tr>
    </table>

    <div class="callout callout-info">
        <strong>Para ver o módulo GRC na barra lateral:</strong> Você deve estar no grupo <strong>Administrator</strong>, <strong>Cyber GRC</strong> ou <strong>Auditor</strong>. Se não vir o GRC Module na barra lateral, peça ao seu administrador para adicioná-lo a um desses grupos. Os GRC Contributors veem um menu GRC mais curto: Task Inbox, Assessment Questionnaire e Risk Register.
    </div>
</div>

<div class="doc-section" id="first-login">
    <h2>Seu Primeiro Login</h2>
    <ol class="steps">
        <li>Abra seu navegador web e acesse a URL da plataforma (ex.: <code>https://tprm.yourcompany.com</code>).</li>
        <li>Digite seu <span class="field-label">Nome de Usuário</span> e <span class="field-label">Senha</span> fornecidos pelo seu administrador.</li>
        <li>Se a autenticação de dois fatores (TOTP) estiver habilitada para sua conta, abra seu aplicativo autenticador (Google Authenticator, Microsoft Authenticator, etc.) e insira o código de 6 dígitos quando solicitado.</li>
        <li>Você será direcionado ao <strong>Dashboard</strong>. A barra superior exibe "Bem-vindo(a), [Seu Nome]" com links para Admin (se você for administrador), Perfil e Logout.</li>
        <li>Veja a barra lateral esquerda. Se você está no grupo <strong>Administrator</strong>, <strong>Cyber GRC</strong> ou <strong>Auditor</strong>, verá <span class="menu-label">GRC Module</span> na barra lateral. Clique nele para expandir a navegação GRC. Os GRC Contributors também o veem, com uma lista de páginas mais curta.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/dashboard.png" alt="The platform dashboard after logging in" loading="lazy">
        <figcaption><strong>O Dashboard.</strong> Após entrar você chega aqui. A barra superior (canto superior direito) tem <strong>Profile</strong> e <strong>Logout</strong>, além de <strong>Admin</strong> se você for administrador. A barra lateral esquerda é seu menu principal, e os cartões mostram os módulos que seus grupos podem abrir.</figcaption>
    </figure>
</div>


<!-- ================================================================
     NOVIDADES NA 3.1.0
     ================================================================ -->
<div class="doc-section" id="whats-new">
    <h2>Novidades na Versão 3.1.0</h2>
    <p>A versão 3.1.0 migra a plataforma para um novo sistema operacional e servidor de banco de dados e amplia a <strong>gestão de contratos (CLM)</strong>. Cada item leva ao respectivo passo a passo completo neste guia.</p>
    <table class="doc-table">
        <tr><th>Novo recurso</th><th>O que faz</th><th>Para quem é</th></tr>
        <tr><td><strong><a href="#admin-updates">Ubuntu 26.04 LTS e MariaDB 11.8</a></strong></td><td>Um novo sistema operacional e servidor de banco de dados. Faça a atualização no host e faça backup antes: a atualização do banco de dados não pode ser revertida.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Política de acesso a contratos</a></strong></td><td>Uma única política decide quem lê, revisa e gerencia contratos: Small team ou Enterprise, contratos restritos com uma lista de acesso nominal e acesso excepcional com um motivo e a revisão de uma segunda pessoa.</td><td>Jurídico, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-account-changes">Atribuições de contratos quando uma conta muda</a></strong></td><td>Quando uma pessoa é desativada, excluída ou perde um papel, suas aprovações, responsabilidades e assinaturas vão para uma fila do Jurídico; nada é reatribuído automaticamente.</td><td>Jurídico, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-approval-rules">Regras e etapas de aprovação</a></strong></td><td>Regras por tipo e valor do contrato indicam quem deve aprovar, em até cinco etapas ordenadas, antes que uma versão seja bloqueada ou enviada para assinatura.</td><td>Jurídico</td></tr>
        <tr><td><strong><a href="#legal-clm-execution-evidence">Evidência de assinatura e correções</a></strong></td><td>Registre uma cópia assinada encontrada mais tarde, corrija os dados da assinatura com um motivo ou rescinda um registro errado com a confirmação de uma segunda pessoa.</td><td>Jurídico</td></tr>
        <tr><td><strong><a href="#legal-clm-docusign">Conector do DocuSign</a></strong></td><td>Envie a versão bloqueada pela sua própria conta do DocuSign; o PDF concluído é baixado, verificado e arquivado, e o contrato passa a Assinado.</td><td>Jurídico, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-acrobat-sign">Conector do Adobe Acrobat Sign</a></strong></td><td>Envie a versão bloqueada pela sua própria conta do Acrobat Sign; a cópia assinada e o respectivo relatório de auditoria voltam para o contrato.</td><td>Jurídico, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-import">Importar contratos assinados</a></strong></td><td>Traga contratos assinados de outro sistema com um arquivo ZIP ou CSV, confira uma prévia e depois ative-os.</td><td>Jurídico, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-terms">Condições vigentes</a></strong></td><td>Veja a condição de qual acordo rege um contrato em um dia escolhido, com o trecho citado.</td><td>Jurídico, Compras</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Acesso temporário de leitura</a></strong></td><td>Permita que uma pessoa leia um contrato até uma data, no máximo 30 dias à frente.</td><td>Jurídico, Compras, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-delete">Exclusão de um contrato</a></strong></td><td>Duas pessoas precisam concordar, e um registro da exclusão é mantido.</td><td>Jurídico, Admins</td></tr>
        <tr><td><strong><a href="#admin-users">Usuários desligados</a></strong></td><td>Quando uma pessoa é removida, tudo pelo que ela era responsável é listado e pode ser repassado a outra pessoa.</td><td>Admins</td></tr>
    </table>

    <h3>Adicionado nas versões 2.6.2 e 3.0.1</h3>
    <table class="doc-table">
        <tr><th>Novo recurso</th><th>O que faz</th><th>Para quem é</th></tr>
        <tr><td><strong><a href="#legal-ccpa">Fornecedores CCPA</a></strong></td><td>Encontre os fornecedores no escopo da Lei de Privacidade do Consumidor da Califórnia, envie o questionário CCPA e acompanhe as lacunas.</td><td>Jurídico, Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#legal-contracts">Contratos (CLM)</a></strong></td><td>Status de contrato de Recebimento até Assinado, cada versão mantida exatamente, redlines do Word, detecção de alterações feitas sem controlar alterações, aprovar ou contestar as edições da contraparte, comentários internos, revisão opcional com IA e um log à prova de adulteração.</td><td>Jurídico, Procurement</td></tr>
        <tr><td><strong><a href="#legal-contract-portal">Link seguro para a contraparte</a></strong></td><td>Compartilhe uma versão do contrato por meio de um link com prazo de validade protegido por um código enviado por e-mail; a contraparte baixa, envia sua resposta, manda mensagens ou confirma que concorda.</td><td>Jurídico</td></tr>
        <tr><td><strong><a href="#legal-contract-signature">Assinatura eletrônica</a></strong></td><td>Envie a versão bloqueada para assinatura: código enviado por e-mail, consentimento, abertura do PDF e digitação do nome; um certificado de conclusão é adicionado e o PDF é selado, com um carimbo do tempo confiável opcional.</td><td>Jurídico</td></tr>
        <tr><td><strong><a href="#admin-super-admin">Nível de conta super-administrador</a></strong></td><td>Somente Super Admins podem criar, editar ou excluir outras contas de administrador.</td><td>Super Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-renewals">Renovações e avisos</a></strong></td><td>Prazos de aviso prévio, decisões de renovação, alertas por e-mail, cartas de notificação e comprovação de que um aviso foi enviado.</td><td>Jurídico, Compras</td></tr>
        <tr><td><strong><a href="#legal-clm-ai">Playbook, Revisão com IA e runbooks</a></strong></td><td>Verifique um contrato em relação às posições do próprio Jurídico, faça perguntas sobre ele e adicione as proteções ausentes como alterações controladas.</td><td>Jurídico</td></tr>
        <tr><td><strong><a href="#legal-clm-insurance">Certificados de seguro</a></strong></td><td>Peça aos fornecedores o certificado e compare-o com a cobertura que o contrato exige.</td><td>Jurídico</td></tr>
        <tr><td><strong><a href="#tprm-srs">Mais fontes de classificações de segurança</a></strong></td><td>Bitsight, SecurityScorecard e Black Kite podem fornecer as pontuações dos fornecedores.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#navigation">Caixa de busca e página inicial das configurações</a></strong></td><td>Pressione <code>/</code> ou <code>Ctrl+K</code> para encontrar qualquer página. As configurações de administração são agrupadas por área.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Modo escuro</a></strong></td><td>Claro, escuro ou igual ao do seu dispositivo.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#language">Configurações de idioma</a></strong></td><td>Use a plataforma em 8 idiomas. Cada pessoa escolhe seu próprio idioma; os admins escolhem quais idiomas estão disponíveis.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#onboarding-workflow">Integração de Compras &amp; ID de Fornecedor</a></strong></td><td>O botão Submit for Review de um fornecedor exige a integração de compras em Sim e um ID de Fornecedor (VID) válido. Uma solicitação enviada pelo formulário de integração não exige nenhum dos dois.</td><td>Procurement, Stakeholders</td></tr>
        <tr><td><strong><a href="#ai-review">Revisão de IA para fornecedores</a></strong></td><td>Um status de revisão dedicado para fornecedores cujos serviços usam IA, além de uma ação "Force AI Review".</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#procurement-cyber-status">Status Cibernético de Compras</a></strong></td><td>Uma página ao vivo mostrando fornecedores em revisão, com um histórico contínuo de atualizações que a equipe cibernética compartilha com compras, além de um resumo semanal por e-mail.</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-grip">Integração Grip Shadow SaaS</a></strong></td><td>Descubra automaticamente aplicativos SaaS usados em toda a sua organização e traga-os para a lista de Shadow SaaS.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#posture-management-role">Função de Gerenciamento de postura (Grip)</a></strong></td><td>Conceda a um usuário o Gerenciamento de postura de Shadow SaaS e o ITDR somente para os tenants SaaS conectados escolhidos, com solicitações de isenção que um administrador aprova.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#shadow-saas-hero">Integração Hero Shadow SaaS</a></strong></td><td>Um provedor alternativo de Shadow SaaS: descubra fornecedores e problemas de segurança do HERO Security e alimente-os na mesma lista de Shadow SaaS. Grip e Hero são mutuamente exclusivos &mdash; use um ou o outro.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#zscaler">Bloqueio Zscaler</a></strong></td><td>Bloqueie o domínio web de um aplicativo não autorizado diretamente no Zscaler com um clique.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-updates">Atualizações no aplicativo</a></strong></td><td>Verifique no seu registro se há uma versão mais nova, de dentro do Portal Admin, e veja as etapas de atualização.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#question-types">Tipos de pergunta de telefone &amp; VAT</a></strong></td><td>Novos tipos de campo de avaliação/integração: um número de telefone com seletor de código de país &amp; bandeira (formatado automaticamente) e um número de VAT da UE com dupla entrada e validação gratuita ao vivo contra o serviço oficial EU VIES.</td><td>Todos</td></tr>
        <tr><td><strong><a href="#question-types">Dados de fornecedor &amp; melhorias de busca</a></strong></td><td>Armazene um número de VAT em cada fornecedor (exibido na página do fornecedor com um atalho "Add VAT"), encontre fornecedores por número de VAT na busca rápida e um banner de pontuação de Integração-Compras mais claro.</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-backup">Backups de banco de dados grandes</a></strong></td><td>O backup e a restauração agora suportam bancos de dados de vários gigabytes e registros muito grandes sem tempo limite.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#assessment-forms">Formulários de avaliação &amp; Preenchimento Automático por IA</a></strong></td><td>Baixe uma avaliação como um PDF preenchível ou planilha Excel, importe de volta um arquivo concluído e &mdash; com um provedor de IA &mdash; preencha automaticamente as respostas a partir dos certificados atuais do fornecedor.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#tprm-action-plan">Plano de Ação do Fornecedor</a></strong></td><td>Agende ações de acompanhamento para um fornecedor (contatar, enviar avaliação, forçar revisão anual) com datas de prazo, responsáveis, alertas por e-mail e notas de status.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#custom-onboarding">Campos de integração personalizados &amp; Dados Personalizados</a></strong></td><td>Capture campos extras específicos da organização em um fornecedor com visibilidade por função, edite-os na aba Custom Data e leia-os na exportação CSV e na API.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#breach-alerts">Alertas de Violação / Cibernéticos</a></strong></td><td>Um feed de violações da cadeia de suprimentos (incluindo incidentes do Grip) com um detalhamento de usuários afetados e ações em massa de reconhecer / falso positivo / excluir.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#admin-acl-groups">Grupos de controle de acesso personalizados</a></strong></td><td>Crie seus próprios grupos ACL, clone permissões de um grupo existente e defina Leitura vs Leitura/Escrita por módulo. Os grupos fornecidos são protegidos.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-templates">Construtor de Modelos de Avaliação</a></strong></td><td>Novos tipos de pergunta (seleção múltipla, telefone, VAT), instruções de certificado orientadas por modelo, controle de campos por função e modelos desativados ocultos por padrão.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Pontuação de riscos personalizável</a></strong></td><td>Renomeie bandas de risco, ajuste limiares de pontuação, escolha cores personalizadas e redefina todos os cinco níveis de probabilidade, cinco níveis de impacto e sete categorias de risco para corresponder à sua matriz de risco aprovada.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Modelos de maturidade configuráveis (SSE-CMM / CMMI)</a></strong></td><td>Escolha uma escala de maturidade de 4 ou 5 níveis, renomeie cada nível e aplique um preset SSE-CMM com um clique. A escala padrão de 4 níveis permanece completamente inalterada quando o recurso está desativado.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#workflow-rules">Regras de fluxo de trabalho</a></strong></td><td>Crie avaliações de acompanhamento automaticamente quando um fornecedor é aprovado ou conclui uma avaliação, sempre ou somente para uma determinada resposta.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#alternate-stakeholders">Partes interessadas alternativas</a></strong></td><td>Atribua uma parte interessada reserva a um fornecedor. A alternativa tem o mesmo acesso de visualização e tarefas que a principal, mas não pode reatribuir partes interessadas, transferir o fornecedor ou gerenciar outras alternativas.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Seleção de módulos do painel</a></strong></td><td>Personalize quais blocos aparecem no seu painel (até 10). As alterações são por usuário.</td><td>Todos os Usuários</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Solicitações de Shadow SaaS</a></strong></td><td>Envie um e-mail às pessoas que usam um aplicativo não aprovado, permita que elas digam como o usam e depois aprove, integre ou negue o aplicativo.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#assessment-respondent">Respondente da avaliação</a></strong></td><td>Defina um destinatário padrão do questionário por fornecedor na aba Custom Data.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">Enviar avaliação ao stakeholder</a></strong></td><td>Opcionalmente, envie ao stakeholder e aos alternativos uma cópia do e-mail da avaliação.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#admin-ai-costs">Estimador de custos de IA</a></strong></td><td>Taxas de custo por plataforma e um limite de gasto mensal que pausa os recursos de IA quando atingido.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#shadow-saas-privacy-alerts">Alertas de privacidade Shadow SaaS</a></strong></td><td>Alertas por e-mail quando a classificação de risco de privacidade avaliada por IA de um aplicativo aumentar.</td><td>Admins</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>Como sei em qual versão estou?</strong> Os administradores podem ir a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Versão</span> para ver a versão instalada. Este guia descreve a <strong>v3.1.0</strong>. Consulte <a href="#admin-updates">Atualização da plataforma</a>.
    </div>
</div>

<div class="doc-section" id="language">
    <h2>Alterando Seu Idioma</h2>
    <p>A interface da plataforma pode ser exibida em <strong>8 idiomas</strong>. Cada pessoa escolhe seu próprio idioma &mdash; alterar afeta apenas <em>sua</em> tela, não a de mais ninguém. Sua escolha é lembrada a cada vez que você faz login.</p>

    <h3>Idiomas disponíveis</h3>
    <table class="doc-table">
        <tr><th>Idioma</th><th>Exibido no menu como</th></tr>
        <tr><td>Inglês</td><td>English</td></tr>
        <tr><td>Espanhol</td><td>Espa&ntilde;ol (Spanish)</td></tr>
        <tr><td>Italiano</td><td>Italiano (Italian)</td></tr>
        <tr><td>Ucraniano</td><td>&#1059;&#1082;&#1088;&#1072;&#1111;&#1085;&#1089;&#1100;&#1082;&#1072; (Ukrainian)</td></tr>
        <tr><td>Chinês (Simplificado)</td><td>&#20013;&#25991; (&#31616;&#20307;), Chinese (Simplified)</td></tr>
        <tr><td>Hindi</td><td>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368; (Hindi)</td></tr>
        <tr><td>Francês</td><td>Fran&ccedil;ais (French)</td></tr>
        <tr><td>Português</td><td>Portugu&ecirc;s (Portuguese)</td></tr>
    </table>
    <p class="callout callout-info" style="margin-top:0;"><strong>Somente os idiomas que seu administrador habilitou aparecerão na sua lista.</strong> O inglês está sempre disponível e não pode ser desativado.</p>

    <h3>Como alterar seu idioma (passo a passo)</h3>
    <ol class="steps">
        <li>Clique em <span class="menu-label">Profile</span> no canto superior direito de qualquer página.</li>
        <li>Na página de Perfil, role para baixo até o cartão <span class="field-label">Language Preference</span>.</li>
        <li>Clique no menu suspenso <span class="field-label">Language</span> e escolha seu idioma. Para voltar ao idioma definido pelo administrador para todos, escolha <strong>System default</strong>.</li>
        <li>Clique em <span class="btn-label">Update Language</span>. A página recarrega e os menus, botões e rótulos agora aparecem no idioma escolhido.</li>
    </ol>
    <figure class="doc-figure narrow">
        <img src="app/docs/profile-language-card.png" alt="Language Preference card on the Profile page" loading="lazy">
        <figcaption><strong>Profile &rarr; Language Preference.</strong> Escolha um idioma e clique em <strong>Update Language</strong>. Escolher <em>System default</em> remove sua preferência pessoal.</figcaption>
    </figure>

    <h3>Para administradores: escolhendo quais idiomas estão disponíveis</h3>
    <p>Os administradores decidem o <strong>idioma padrão</strong> (usado para novos usuários e para a página de login antes de qualquer pessoa entrar) e quais idiomas todos podem escolher.</p>
    <ol class="steps">
        <li>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span>.</li>
        <li>Encontre o menu suspenso <span class="field-label">Default Language</span> e escolha o padrão para toda a organização.</li>
        <li>Em <span class="field-label">Enabled Languages</span>, marque os idiomas que deseja disponibilizar. (O inglês está sempre marcado e não pode ser desativado.)</li>
        <li>Clique em <span class="btn-label">Save Configuration</span>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-general-language.png" alt="Default Language and Enabled Languages settings in Admin General" loading="lazy">
        <figcaption><strong>Admin &rarr; General.</strong> Defina o <strong>Default Language</strong> e marque os <strong>Enabled Languages</strong> que os usuários podem escolher.</figcaption>
    </figure>

    <div class="callout callout-warning">
        <strong>Bom saber:</strong> A interface é traduzida sempre que existe uma tradução para o seu idioma; uma string que ainda não foi traduzida recorre ao inglês, portanto você ainda pode ver algum rótulo ocasional em inglês. O conteúdo que você ou seus fornecedores digitam (nomes de fornecedores, notas, nomes de arquivos enviados, respostas de texto livre) é sempre exibido exatamente como inserido. As <em>perguntas</em> das avaliações de fornecedores podem ser traduzidas automaticamente para exibição quando um provedor de IA está configurado (veja <a href="#admin-ai">Integração de IA</a>); sem um, elas permanecem no idioma em que foram escritas. Os valores de resposta armazenados sempre permanecem em inglês para que a pontuação e os relatórios permaneçam consistentes em todos os idiomas.
    </div>
</div>

<div class="doc-section" id="dashboard-modules">
    <h2>Seu Perfil: Módulos do Painel e Aparência</h2>
    <p>Abra <span class="menu-label">Perfil</span> na parte inferior da barra lateral ou na barra superior. O que você altera ali afeta somente a sua própria conta.</p>
    <h3>Módulos do Painel</h3>
    <p>No cartão <span class="field-label">Módulos do Painel</span>, marque até 10 módulos para o seu painel e clique em <span class="btn-label">Salvar Módulos</span>. Somente os módulos aos quais você tem acesso são listados:</p>
    <ul>
        <li>Análise de risco FAIR, Pontuação SRS</li>
        <li>Integração de Fornecedores, Avaliações de Fornecedores, Revisões Anuais, Contratos, Tarefas Cibernéticas</li>
        <li>Conformidade GRC</li>
        <li>Gerenciamento de postura (somente quando o Grip está conectado)</li>
        <li>Administração do sistema (administradores)</li>
    </ul>
    <h3>Claro ou escuro</h3>
    <p>No cartão <span class="field-label">Aparência</span>, escolha <span class="field-label">Igual ao sistema</span> (o padrão, segue o seu dispositivo), <span class="field-label">Claro</span> ou <span class="field-label">Escuro</span> e clique em <span class="btn-label">Salvar aparência</span>.</p>
    <h3>Foto do perfil</h3>
    <p>No cartão <span class="field-label">Foto do perfil</span>, você pode adicionar uma imagem JPEG, PNG ou WebP de até 10 MB. Ela é recortada em um pequeno quadrado, os dados ocultos da foto, como o local, são removidos, e as pessoas conectadas a veem como um círculo ao lado do seu nome. Você pode removê-la a qualquer momento.</p>
</div>


<!-- ================================================================
     PHONE & VAT QUESTION TYPES + VENDOR DATA IMPROVEMENTS
     ================================================================ -->
<div class="doc-section" id="question-types">
    <h2>Tipos de Pergunta Telefone &amp; VAT</h2>
    <p>O <strong>Construtor de modelos</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Construtor de modelos</span>) tem dois tipos de pergunta que capturam dados de contato e fiscais em um formato limpo e consistente. Eles podem ser usados em qualquer modelo de avaliação ou de integração e, como as outras perguntas, podem ser mapeados para um campo do fornecedor, de modo que a resposta vá para o registro do fornecedor.</p>

    <h3>Telefone</h3>
    <p>O tipo <strong>Telefone</strong> exibe um seletor de país com uma bandeira e código de discagem ao lado da caixa de número. Os Estados Unidos aparecem em primeiro lugar; todos os outros países seguem em ordem alfabética. Independentemente do formato digitado &mdash; <code>314-444-5544</code>, <code>(314)&nbsp;444-5544</code> ou <code>3144445544</code> &mdash; o número é armazenado em um único formato internacional uniforme (por exemplo, selecionar a bandeira dos EUA e digitar <code>3144445544</code> armazena <code>+13144445544</code>). O formulário padrão de Solicitação de Integração de Fornecedor agora usa este tipo para o número de telefone do contato principal, e o campo de telefone da <strong>atestação</strong> da avaliação também o utiliza.</p>

    <h3>VAT (Número de IVA da UE)</h3>
    <p>O tipo <strong>VAT</strong> é para números de IVA europeus. Para proteger contra erros de digitação, ele deve ser <strong>inserido duas vezes</strong> e as duas entradas devem corresponder antes de ser salvo. O número é armazenado em uma forma consistente (maiúsculas, sem espaços ou pontuação &mdash; por exemplo <code>DE123456789</code>).</p>
    <ul>
        <li><strong>Validação gratuita ao vivo.</strong> Quando você termina de digitar, a plataforma verifica o número no serviço oficial <strong>EU VIES</strong> (o Sistema de Intercâmbio de Informações sobre IVA da Comissão Europeia). O VIES é gratuito, não requer conta e reflete o registro ao vivo de cada estado-membro.</li>
        <li><strong>Consultivo, nunca bloqueante.</strong> Se o VIES não puder confirmar o número, ele ainda é salvo &mdash; um aviso simplesmente pede que você o verifique novamente. Se o VIES estiver momentaneamente lento ou o registro de um país estiver temporariamente indisponível, o número é salvo e você é informado para verificá-lo mais tarde.</li>
        <li><strong>Detalhes sob demanda.</strong> Quando o VIES confirma um número, um botão de informação (&#9432;) aparece ao lado. Ao clicar, abre um painel mostrando o nome e endereço da empresa registrada retornados pelo VIES.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Mapeando VAT para o registro do fornecedor.</strong> Um campo dedicado <code>vat_number</code> está disponível, de modo que uma pergunta VAT mapeada para ele armazena o valor no fornecedor. Ao escolher o tipo de pergunta VAT no Template Builder, esse mapeamento é selecionado automaticamente para você.
    </div>

    <h3>VAT na página do fornecedor</h3>
    <p>O número de VAT do fornecedor é exibido no cartão de <strong>Informações do Fornecedor</strong> na página do fornecedor (intitulada Vendor Dashboard). Se não houver VAT registrado, um botão <strong>&ldquo;+ Add VAT&rdquo;</strong> aparece para entrar diretamente no modo de edição com o campo VAT em foco.</p>

    <h3>Encontrando fornecedores pelo número de VAT</h3>
    <p>A caixa de <strong>busca rápida</strong> no canto superior direito da plataforma agora também corresponde ao número de VAT, além do nome do fornecedor, domínio e stakeholder. Correspondências diretas com o nome, domínio ou número de VAT de um fornecedor são sempre exibidas primeiro.</p>

    <h2>Banner de pontuação de Integração de Compras</h2>
    <p>Quando o status de <strong>Procurement Onboarding</strong> de um fornecedor está definido como <strong>No</strong>, um banner agora deixa claro que <em>a pontuação automatizada do fornecedor está desativada até que o fornecedor conclua a Integração de Compras</em>. Ele aparece tanto na página do fornecedor quanto abaixo da pergunta de avaliação correspondente, e é atualizado imediatamente conforme a resposta muda.</p>

    <h2>Envio de avaliação: campos obrigatórios verificados primeiro</h2>
    <p>Quando um fornecedor clica em <strong>Submit</strong> em uma avaliação, a plataforma agora verifica se cada pergunta obrigatória está respondida <em>antes</em> de solicitar os detalhes de atestação do remetente. Anteriormente, uma resposta faltando só era reportada após o preenchimento da atestação, obrigando a preenchê-la novamente.</p>
</div>


<!-- ================================================================
     GRC MODULE - COMPREHENSIVE DOCUMENTATION
     ================================================================ -->
<div class="doc-section" id="grc-overview">
    <h2>Módulo GRC: O Que é Governança, Risco &amp; Conformidade?</h2>
    <p><strong>GRC</strong> significa <strong>Governance, Risk, and Compliance</strong> (Governança, Risco e Conformidade). É a prática de garantir que sua organização cumpra os requisitos regulatórios, siga as melhores práticas de segurança, gerencie riscos e possa comprovar conformidade a auditores e reguladores.</p>

    <p>O módulo GRC ajuda você a:</p>
    <ul>
        <li><strong>Avaliar sua maturidade de segurança</strong> usando um único questionário unificado que mapeia para múltiplos frameworks de conformidade simultaneamente</li>
        <li><strong>Rastrear conformidade</strong> em relação a SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls e mais</li>
        <li><strong>Gerenciar controles internos</strong> &mdash; documentar as medidas de segurança que sua organização implementou</li>
        <li><strong>Coletar e armazenar evidências</strong> &mdash; fazer upload de capturas de tela, exportações de configuração, documentos de política e certificados que comprovam conformidade</li>
        <li><strong>Gerenciar políticas</strong> &mdash; criar, versionar, aprovar e publicar políticas de segurança organizacionais</li>
        <li><strong>Executar auditorias</strong> &mdash; planejar auditorias, registrar constatações, atribuir remediação e rastrear o encerramento</li>
        <li><strong>Rastrear riscos</strong> &mdash; manter um registro de riscos com pontuação de probabilidade/impacto e planos de tratamento</li>
        <li><strong>Monitorar continuamente</strong> &mdash; configurar verificações automatizadas que validam controles de conformidade em um cronograma</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Conceito Importante &mdash; Perguntas Unificadas:</strong> A plataforma contém <strong>173 perguntas de segurança unificadas</strong> organizadas em <strong>15 domínios de segurança</strong> (Governança, Gestão de Identidade &amp; Acesso, Segurança de Dados, Segurança de Rede, etc.). Cada pergunta é pré-mapeada para requisitos específicos em múltiplos frameworks de conformidade. Quando você responde a uma pergunta uma vez, a resposta se aplica automaticamente a cada framework para o qual essa pergunta está mapeada. Isso elimina a necessidade de responder à mesma pergunta separadamente para SOC 2, ISO 27001 e PCI DSS.
    </div>
</div>


<div class="doc-section" id="grc-getting-started">
    <h2>Primeiros Passos com GRC &mdash; Guia de Início Rápido</h2>
    <p>Se você é totalmente novo no módulo GRC, siga estas etapas em ordem. Ao final, você terá uma avaliação de conformidade completa com pontuações em todos os frameworks.</p>

    <div class="callout callout-info">
        <strong>Pré-requisitos:</strong><br>
        &bull; Você deve estar logado como usuário no grupo <strong>Administrator</strong> ou <strong>Cyber GRC</strong><br>
        &bull; Você deve conseguir ver <span class="menu-label">GRC Module</span> na barra lateral esquerda<br>
        &bull; Se você não o vir, peça ao seu administrador que o atribua ao grupo Cyber GRC (Admin &rarr; Usuários &rarr; clique no botão Grupos ao lado do seu nome &rarr; marque "Cyber GRC" &rarr; Guardar Atribuições)
    </div>

    <p>O fluxo de trabalho recomendado é:</p>
    <ol>
        <li><strong>Criar uma Avaliação</strong> &mdash; Define o escopo e o propósito da sua revisão de conformidade</li>
        <li><strong>Responder às Perguntas</strong> &mdash; Trabalhe nas 173 perguntas unificadas, avaliando seu nível de maturidade em cada uma</li>
        <li><strong>Fazer Upload de Evidências</strong> &mdash; Anexe documentos, capturas de tela e arquivos que comprovem suas respostas</li>
        <li><strong>Ver Suas Pontuações</strong> &mdash; Verifique seus percentuais de conformidade na página Frameworks</li>
        <li><strong>Gerar Relatórios</strong> &mdash; Crie relatórios detalhados de conformidade por framework para auditores</li>
    </ol>
    <p>Cada etapa é explicada em detalhes abaixo.</p>
</div>


<div class="doc-section" id="grc-step1">
    <h2>Etapa 1: Criar Sua Primeira Avaliação</h2>
    <p>Uma <strong>Avaliação</strong> é uma revisão de conformidade da sua organização. Representa uma avaliação em um ponto no tempo em que você responde a perguntas de segurança, registra classificações de maturidade e coleta evidências. Pense nela como uma "fotografia da conformidade".</p>

    <h3>Como Criar uma Nova Avaliação</h3>
    <ol class="steps">
        <li>Na barra lateral esquerda, clique em <span class="menu-label">GRC Module</span> para expandi-lo.</li>
        <li>Clique na seção <span class="menu-label">Assessment &amp; Audit</span> para expandi-la.</li>
        <li>Clique em <span class="menu-label">Assessment Questionnaire</span>. Isso abre a página principal de avaliação.</li>
        <li>No topo da página, você verá um botão <span class="btn-label">New Assessment</span>. Clique nele.</li>
        <li>Um formulário aparecerá. Preencha os seguintes campos:
            <ul>
                <li><span class="field-label">Title</span> &mdash; Dê à sua avaliação um nome descritivo. Exemplo: <code>2026 Annual Security Assessment - ACME Corp</code></li>
                <li><span class="field-label">Description</span> &mdash; Opcional. Uma breve nota sobre a finalidade desta avaliação.</li><li><span class="field-label">Type</span> &mdash; Selecione o tipo de avaliação:
                    <ul>
                        <li><strong>Initial</strong> &mdash; Sua primeira avaliação (recomendada para novos usuários)</li>
                        <li><strong>Periodic</strong> &mdash; Uma avaliação recorrente regular (ex.: revisão anual)</li>
                        <li><strong>Targeted</strong> &mdash; Uma avaliação focada em uma área específica</li>
                        <li><strong>Pre-Audit</strong> &mdash; Preparação antes de uma auditoria formal</li>
                        <li><strong>Certification</strong> &mdash; Avaliação para fins de certificação (ex.: SOC 2 Type II)</li>
                    </ul>
                </li>
                <li><span class="field-label">Scope</span> &mdash; Selecione ou descreva o escopo organizacional. Define qual parte da sua organização está sendo avaliada (ex.: "Todos os sistemas de TI" ou "Infraestrutura em Nuvem").</li>
                <li><span class="field-label">Auditor líder</span>: selecione a pessoa que conduz esta avaliação. A lista suspensa mostra somente usuários dos grupos Administrador ou Cyber GRC. Um auditor líder cuja conta foi desativada continua selecionado até você escolher outro.</li>
                <li><span class="field-label">Início Planejado</span> e <span class="field-label">Fim Planejado</span>: quando você pretende começar e terminar.</li>
            </ul>
        </li>
        <li>Clique em <span class="btn-label">Create Assessment</span>.</li>
        <li>Sua nova avaliação é criada com o status <span class="status-label">Draft</span>. Você pode começar a responder às perguntas.</li>
    </ol>

    <div class="example-box">
        <strong>Exemplo:</strong> Você está conduzindo a primeira revisão anual de segurança da sua organização.<br><br>
        &bull; Título: <code>2026 Annual Security Assessment</code><br>
        &bull; Tipo: <code>Initial</code><br>
        &bull; Escopo: <code>All Corporate IT Systems</code><br>
        &bull; Auditor Principal: <code>Jane Smith</code><br>
        &bull; Data de Início: <code>March 1, 2026</code><br>
        &bull; Data de Término: <code>April 30, 2026</code>
    </div>

    <h3>Status de Avaliação</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>Significado</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>A avaliação foi criada, mas o trabalho ainda não começou. As perguntas podem ser respondidas.</td></tr>
        <tr><td><span class="status-label">In Progress</span></td><td>Avaliação ativa &mdash; os membros da equipe estão respondendo às perguntas e fazendo upload de evidências.</td></tr>
        <tr><td><span class="status-label">Under Review</span></td><td>Todas as perguntas respondidas &mdash; um auditor principal ou validador está revisando as respostas.</td></tr>
        <tr><td><span class="status-label">Completed</span></td><td>A avaliação está concluída. Uma avaliação concluída não pode ser excluída.</td></tr>
        <tr><td><span class="status-label">Archived</span></td><td>Avaliação histórica mantida para registros. Não mais ativa. Clique em <span class="btn-label">Unarchive</span> para trazê-la de volta com o status que tinha antes.</td></tr>
    </table>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment.png" alt="Assessment list on the Assessment Questionnaire page" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Assessment Questionnaire.</strong> Cada avaliação é listada com sua referência, título, tipo, status, auditor principal, pontuação CSF atual e % de conformidade, e data planejada. Use <span class="btn-label">New Assessment</span> para iniciar uma, ou <span class="btn-label">Open</span> para continuar respondendo a uma existente. As guias de status na parte superior filtram a lista.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step2">
    <h2>Etapa 2: Responder às Perguntas da Avaliação</h2>
    <p>Depois de criar uma avaliação, você precisa responder às 173 perguntas de segurança unificadas. Cada pergunta pertence a um dos 15 domínios de segurança.</p>

    <h3>Os 15 Domínios de Segurança</h3>
    <table class="doc-table">
        <tr><th>Código</th><th>Nome do Domínio</th><th>Perguntas</th><th>O Que Abrange</th></tr>
        <tr><td><code>GOV</code></td><td>Governance &amp; Leadership</td><td>12</td><td>Liderança do programa de segurança, estratégia, orçamento, relatórios ao conselho</td></tr>
        <tr><td><code>IAM</code></td><td>Identity &amp; Access Management</td><td>14</td><td>Contas de usuário, autenticação, controles de acesso, acesso privilegiado</td></tr>
        <tr><td><code>DSP</code></td><td>Data Security &amp; Privacy</td><td>12</td><td>Classificação de dados, criptografia, privacidade, prevenção de perda de dados</td></tr>
        <tr><td><code>EPS</code></td><td>Endpoint &amp; Platform Security</td><td>10</td><td>Laptops, servidores, dispositivos móveis, patching, EDR</td></tr>
        <tr><td><code>NET</code></td><td>Network Security</td><td>11</td><td>Firewalls, segmentação, VPN, segurança DNS, Wi-Fi</td></tr>
        <tr><td><code>APS</code></td><td>Application Security</td><td>10</td><td>Desenvolvimento seguro, revisões de código, segurança de API, WAF</td></tr>
        <tr><td><code>OPS</code></td><td>Security Operations</td><td>12</td><td>SIEM, logging, monitoramento, varredura de vulnerabilidades, SOC</td></tr>
        <tr><td><code>INC</code></td><td>Incident Management</td><td>10</td><td>Planos de resposta a incidentes, exercícios de tabletop, notificação de violação</td></tr>
        <tr><td><code>SCM</code></td><td>Supply Chain &amp; Third Party</td><td>10</td><td>Gestão de fornecedores, risco da cadeia de suprimentos, contratos</td></tr>
        <tr><td><code>PHY</code></td><td>Physical &amp; Environmental</td><td>8</td><td>Centros de dados, controle de acesso por crachá, CCTV, controles ambientais</td></tr>
        <tr><td><code>HRS</code></td><td>Human Resources Security</td><td>10</td><td>Verificações de antecedentes, treinamento de segurança, procedimentos de desligamento</td></tr>
        <tr><td><code>BCP</code></td><td>Business Continuity</td><td>10</td><td>Backup, recuperação de desastres, testes de BCP, RTO/RPO</td></tr>
        <tr><td><code>CRY</code></td><td>Cryptography &amp; Key Management</td><td>8</td><td>Padrões de criptografia, rotação de chaves, gestão de certificados</td></tr>
        <tr><td><code>CMP</code></td><td>Compliance &amp; Assurance</td><td>9</td><td>Conformidade regulatória, auditoria interna, prontidão para auditoria externa</td></tr>
        <tr><td><code>AIG</code></td><td>Governança e Confiabilidade de IA</td><td>27</td><td>Políticas e inventário de IA, gestão de riscos de IA, equidade, transparência, IA de terceiros</td></tr>
    </table>

    <h3>Como Responder às Perguntas</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Assessment Questionnaire</span>.</li>
        <li>Encontre sua avaliação na lista e clique em <span class="btn-label">Open</span>.</li>
        <li>Você verá os 15 domínios de segurança listados como uma linha de abas (GOV, IAM, DSP e assim por diante). Clique em uma aba para ver as perguntas daquele domínio, ou em <strong>All Domains</strong> para ver todas as perguntas.</li>
        <li>Para cada pergunta, você precisa fornecer duas informações:
            <ul>
                <li><span class="field-label">Maturity Rating</span> &mdash; Quão madura é a implementação deste controle pela sua organização? A escala é 1&ndash;4 por padrão, ou 1&ndash;5 quando um modelo de maturidade personalizado está configurado (veja <a href="#admin-risk-scoring">Modelos de Maturidade Configuráveis</a>). Rótulos padrão dos níveis:
                    <ul>
                        <li><strong>1 &mdash; Inicial:</strong> Sem processo formal. Feito de forma inconsistente ou inexistente.</li>
                        <li><strong>2 &mdash; Em Desenvolvimento:</strong> Alguns processos existem, mas não são seguidos de forma consistente. Parcialmente documentado.</li>
                        <li><strong>3 &mdash; Definido:</strong> Processos formais e documentados estão em vigor e são seguidos de forma consistente.</li>
                        <li><strong>4 &mdash; Gerenciado:</strong> Os processos são medidos, monitorados e continuamente melhorados.</li>
                    </ul>
                </li>
                <li><span class="field-label">Conformity Status</span> &mdash; Seu status de conformidade para esta pergunta:
                    <ul>
                        <li><strong>Conforming</strong> &mdash; Totalmente implementado e atende ao requisito</li>
                        <li><strong>Partial</strong> &mdash; Parcialmente implementado; algumas lacunas permanecem</li>
                        <li><strong>Non-Conforming</strong> &mdash; Não implementado ou não atende ao requisito</li>
                        <li><strong>Not Applicable</strong> &mdash; Esta pergunta não se aplica à sua organização</li>
                    </ul>
                </li>
            </ul>
        </li>
        <li>Opcionalmente, adicione <span class="field-label">Notes</span> para explicar sua resposta. Isso é altamente recomendado &mdash; os auditores vão querer ver seu raciocínio.</li>
        <li>Suas respostas são <strong>salvas automaticamente</strong> enquanto você trabalha. Não é necessário clicar em um botão de salvar. Se você alterar uma resposta que já foi validada, ela volta para Pending para que possa ser verificada novamente.</li>
        <li>Continue respondendo às perguntas em todos os 15 domínios. Não é necessário concluir tudo em uma sessão &mdash; volte a qualquer momento para retomar.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Dica &mdash; Maturidade influencia Conformidade:</strong> Quando você define uma classificação de maturidade, o sistema pode derivar automaticamente o status de conformidade: Maturidade 3-4 = Conforming, Maturidade 2 = Partial, Maturidade 1 = Non-Conforming. Você pode substituir isso se necessário.
    </div>

    <div class="callout callout-warning">
        <strong>Importante:</strong> Cada pergunta que você responde mapeia para requisitos em múltiplos frameworks. Por exemplo, responder a uma pergunta sobre "Autenticação Multifator" (no domínio IAM) atualiza simultaneamente suas pontuações de conformidade para SOC 2, ISO 27001, PCI DSS, NIST CSF e CMMC. Você nunca precisa responder ao mesmo conceito duas vezes.
    </div>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment-questions.png" alt="Answering questions in the assessment questionnaire" loading="lazy">
        <figcaption><strong>Respondendo ao questionário.</strong> O cabeçalho rastreia o <em>Progresso</em>, a <em>Maturidade CSF</em> ao vivo e a <em>Conformidade</em> enquanto você trabalha. As abas de domínio (GOV, IAM, DSP, &hellip;) mostram a pontuação atual daquele domínio; clique em uma para ir às suas perguntas. Para cada pergunta você define uma classificação de <strong>Maturidade</strong> (1&ndash;5 ou N/A, conforme a escala configurada) e um status de <strong>Conformidade</strong> &mdash; as respostas são salvas automaticamente. Use <span class="btn-label">Show Unanswered Questions</span> para encontrar o que falta.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step3">
    <h2>Etapa 3: Fazer Upload de Evidências</h2>
    <p>As evidências provam que suas respostas são precisas. Os auditores vão esperar ver evidências para cada afirmação de conformidade. As evidências podem incluir capturas de tela, exportações de configuração, documentos de política, logs de auditoria, certificados e muito mais.</p>

    <h3>Como Fazer Upload de Evidências Durante uma Avaliação</h3>
    <ol class="steps">
        <li>Ao responder a uma pergunta no <span class="menu-label">Assessment Questionnaire</span>, clique em <span class="btn-label">Notes</span> nessa pergunta. O painel que se abre tem uma seção <strong>Evidence Attachments</strong>.</li>
        <li>Selecione um arquivo do seu computador. Os tipos suportados incluem PDF, imagens (PNG, JPG), documentos Word, planilhas Excel e arquivos de texto.</li>
        <li>Clique em <span class="btn-label">Upload</span>.</li>
        <li>O nome do arquivo se torna o título da evidência, portanto dê ao arquivo um nome claro antes de enviá-lo (ex.: "Captura de Tela da Configuração MFA - Console Admin do Okta.png").</li>
        <li>A evidência é automaticamente vinculada à pergunta de avaliação atual.</li>
        <li>Você pode fazer upload de vários arquivos de evidência por pergunta.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Segurança:</strong> Todos os arquivos de evidência enviados são criptografados (AES-256-CBC) antes de serem armazenados no banco de dados. Ao baixar evidências, elas são descriptografadas em tempo real. Isso garante que documentos de conformidade sensíveis sejam protegidos em repouso.
    </div>

    <h3>Biblioteca de Evidências</h3>
    <p>Você também pode gerenciar evidências separadamente via <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span>. Esta página mostra todas as evidências em todas as avaliações e controles, com filtragem por tipo, status e data de expiração.</p>
</div>


<div class="doc-section" id="grc-step4">
    <h2>Etapa 4: Ver Suas Pontuações de Conformidade</h2>
    <p>À medida que você responde às perguntas, a plataforma calcula seu percentual de conformidade para cada framework em tempo real.</p>

    <h3>Visualizando Pontuações na Página de Frameworks</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>.</li>
        <li>No topo da página, você verá um menu suspenso <span class="field-label">Assessment</span>. Selecione a avaliação para a qual deseja ver as pontuações. Por padrão, a avaliação mais recente é selecionada.</li>
        <li>Abaixo do menu suspenso, você verá cartões de framework &mdash; um para cada framework de conformidade que tem perguntas mapeadas. Cada cartão mostra:
            <ul>
                <li>Um <strong>gráfico de rosca</strong> mostrando <strong>Question Readiness</strong> (ex.: 75%), com as contagens em que se baseia escritas abaixo dele</li>
                <li>O <strong>código e nome do framework</strong> (ex.: "SOC2 &mdash; SOC 2 Type II")</li>
                <li>A pontuação de <strong>Maturidade Média</strong> (se existirem dados de maturidade, exibida como ex.: "3.50 / 4.00")</li>
                <li>Contagens de métricas: <strong>Conforming</strong>, <strong>Partial</strong>, <strong>Non-Conforming</strong> e <strong>Perguntas mapeadas</strong></li>
            </ul>
        </li>
        <li>Clique em qualquer cartão de framework para abrir o <strong>Compliance Report</strong> detalhado daquele framework.</li>
    </ol>

    <h3>Cálculo do Percentual de Conformidade</h3>
    <p>O percentual de conformidade é calculado como:</p>
    <div class="example-box">
        <strong>Fórmula:</strong> <code>(Conforming + Partial &times; 0.5) &divide; Applicable Mapped Answers &times; 100</code><br><br>
        &bull; Respostas <strong>Conforming</strong> contam como 100% concluídas<br>
        &bull; Respostas <strong>Partial</strong> contam como 50% concluídas<br>
        &bull; Respostas <strong>Not Applicable</strong> são excluídas do cálculo<br>
        &bull; Respostas <strong>Non-Conforming</strong> e <strong>Not Assessed</strong> contam como 0%
    </div><p>O cartão de framework conta cada resposta a uma pergunta mapeada para o framework. O Compliance Report pontua cada requisito, portanto seu percentual pode ser diferente do exibido no cartão.</p>

    <h3>Frameworks Suportados Atualmente</h3>
    <table class="doc-table">
        <tr><th>Framework</th><th>Versão</th><th>Perguntas Mapeadas</th></tr>
        <tr><td>NIST Cybersecurity Framework (CSF)</td><td>2.0</td><td>146</td></tr>
        <tr><td>ISO/IEC 27001</td><td>2022</td><td>146</td></tr>
        <tr><td>SOC 2 Type II</td><td>2017</td><td>146</td></tr>
        <tr><td>PCI DSS</td><td>4.0</td><td>132</td></tr>
        <tr><td>CMMC / NIST 800-171</td><td>v2.0</td><td>97</td></tr>
        <tr><td>CIS Controls</td><td>v8</td><td>95</td></tr>
        <tr><td>NIST SP 800-171</td><td>Rev 2</td><td>90</td></tr>
        <tr><td>HIPAA Security Rule</td><td>2013</td><td>61</td></tr>
        <tr><td>NIST AI Risk Management Framework</td><td>1.0</td><td>43</td></tr>
        <tr><td>Sarbanes-Oxley Act (SOX)</td><td>2002</td><td>19</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-step5">
    <h2>Etapa 5: Gerar um Relatório de Conformidade de Framework</h2>
    <p>Depois de responder às perguntas, você pode gerar um relatório detalhado de conformidade para qualquer framework. Este relatório é adequado para compartilhar com auditores, reguladores ou gestores.</p>

    <h3>Como Gerar um Relatório</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>.</li>
        <li>Selecione sua avaliação no menu suspenso <span class="field-label">Assessment</span> no topo.</li>
        <li>Clique no cartão do framework sobre o qual deseja gerar o relatório (ex.: "SOC2 &mdash; SOC 2 Type II").</li>
        <li>A página <strong>Framework Compliance Report</strong> abre, mostrando:
            <ul>
                <li><strong>Cabeçalho do Relatório</strong> &mdash; Nome do framework, título da avaliação, tipo, status, escopo, auditor principal, datas e <strong>Requirement Coverage</strong>, com as contagens em que se baseia e quantos requisitos não têm nenhuma pergunta mapeada</li>
                <li><strong>Estatísticas Resumidas</strong> &mdash; Cartões clicáveis mostrando Total de Requisitos, Conforming, Partial, Non-Conforming, Not Assessed e contagens de N/A</li>
                <li><strong>Cartões de Requisitos</strong> &mdash; Um cartão por requisito do framework, mostrando a referência do requisito, título, distintivo de status e todas as perguntas mapeadas com suas respostas</li>
            </ul>
        </li>
        <li>Para <strong>filtrar requisitos por status</strong>, clique em qualquer um dos cartões de estatísticas resumidas no topo. Por exemplo, clique em <strong>Non-Conforming</strong> para mostrar apenas os requisitos não conformes. Clique novamente (ou clique em "Total Requirements") para mostrar todos.</li>
        <li>Para <strong>imprimir o relatório</strong>, clique no botão <span class="btn-label">Print Report</span> no topo. O diálogo de impressão do seu navegador abrirá. Você pode imprimir em papel ou selecionar "Salvar como PDF" para criar um arquivo PDF.</li>
    </ol>

    <h3>O Que Cada Cartão de Requisito Mostra</h3>
    <p>Para cada requisito no relatório, você verá:</p>
    <ul>
        <li><strong>Referência do Requisito</strong> &mdash; O número de referência oficial (ex.: "CC6.1" para SOC 2)</li>
        <li><strong>Título do Requisito</strong> &mdash; O que o requisito diz</li>
        <li><strong>Distintivo de Status</strong> &mdash; Codificado por cores: verde (Conforming), âmbar (Partial), vermelho (Non-Conforming), cinza (Not Assessed / N/A)</li>
        <li><strong>Perguntas Mapeadas</strong> &mdash; Cada pergunta que mapeia para este requisito, mostrando:
            <ul>
                <li>Referência e texto da pergunta</li>
                <li>Classificação de maturidade (1-4) com uma barra visual</li>
                <li>Status de conformidade</li>
                <li>Status de validação (Pending, Validated, Rejected, Needs Review)</li>
                <li>Nome do avaliador e data</li>
                <li>Força do mapeamento (Exact, Strong, Partial, Related)</li>
                <li>Notas do avaliador</li>
                <li>Notas de validação</li>
                <li>Anexos de evidência (com links de download)</li>
            </ul>
        </li>
    </ul>
</div>


<div class="doc-section" id="grc-fairscore">
    <h2>Painel de Pontuação de Maturidade CSF</h2>
    <p>A página <strong>CSF Maturity Score</strong> fornece um painel visual mostrando a maturidade da sua organização em todos os 15 domínios de segurança, alinhada ao NIST Cybersecurity Framework.</p>

    <h3>Como Acessar</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">CSF Maturity Score</span>.</li>
        <li>Se você tiver várias avaliações, selecione a desejada no menu suspenso.</li>
        <li>A página mostra:
            <ul>
                <li><strong>Overall FAIR Score</strong> &mdash; Uma pontuação de maturidade média ponderada em todos os domínios</li>
                <li><strong>Radar Chart</strong> &mdash; Um gráfico visual de aranha/radar plotando suas pontuações em todos os 15 domínios</li>
                <li><strong>Cartões de Pontuação por Domínio</strong> &mdash; Cartões individuais para cada domínio mostrando maturidade média, perguntas respondidas e distribuição de conformidade</li>
                <li><strong>Framework Question Readiness</strong> &mdash; Barras horizontais mostrando, para cada framework, quantas perguntas mapeadas são atendidas</li>
                <li><strong>Risk Heatmap</strong> &mdash; Riscos ativos por probabilidade e impacto, com um link para o Risk Register completo</li><li><strong>Gap Analysis, Top Findings</strong> &mdash; Uma tabela das perguntas respondidas como Partial ou Non-Conforming e dos requisitos de framework que cada uma afeta</li>
            </ul>
        </li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grc-fairscore.png" alt="CSF Maturity Score dashboard with radar chart" loading="lazy">
        <figcaption><strong>GRC Module &rarr; CSF Maturity Score.</strong> Os quatro blocos principais &mdash; <em>CSF Maturity Score</em> (escala reflete o modelo de maturidade configurado; padrão 1&ndash;4), <em>Compliance Rate</em>, <em>Questions Answered</em> e <em>Gaps Found</em> &mdash; resumem sua postura de relance. O <strong>Security Domain Maturity Radar</strong> plota todos os 15 domínios, e a lista à direita fornece a pontuação média exata de cada domínio. Selecione a avaliação desejada no menu suspenso no topo.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-gaps">
    <h2>Análise de Lacunas</h2>
    <p>A página de <strong>Gap Analysis</strong> reúne todas as fraquezas encontradas durante uma avaliação &mdash; cada pergunta respondida como <strong>Non-Conforming</strong> ou <strong>Partial</strong> &mdash; em uma lista de trabalho priorizada. Ela responde à pergunta "onde estamos aquém, e o que cada deficiência afeta?"</p>

    <h3>Como Acessar</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Gaps</span>.</li>
        <li>Selecione a avaliação que deseja analisar no menu suspenso <span class="field-label">Assessment</span>.</li>
    </ol>

    <h3>O Que a Página Mostra</h3>
    <p>Quatro blocos de resumo no topo contam seu <strong>Total de Lacunas</strong>, <strong>Non-Conforming</strong>, <strong>Partial</strong> e lacunas <strong>Com Risco Vinculado</strong>. Abaixo deles, cada lacuna é listada como uma linha com:</p>
    <ul>
        <li><strong>Gravidade</strong> &mdash; um distintivo: <em>Non-Conforming</em> (vermelho) ou <em>Partial</em> (âmbar).</li>
        <li><strong>Domínio</strong> e <strong>Ref</strong> &mdash; o domínio de segurança e a referência exata da pergunta (ex.: <code>GOV-08</code>).</li>
        <li><strong>Constatação</strong> &mdash; o texto da pergunta descrevendo o que está faltando.</li>
        <li><strong>Impacto no Framework</strong> &mdash; distintivos para cada requisito de framework que esta lacuna afeta, para que você veja de relance se uma única correção melhora SOC 2, ISO 27001, PCI DSS e mais ao mesmo tempo.</li>
        <li><strong>Risco</strong> &mdash; se um risco foi registrado para esta lacuna, e uma ação <span class="btn-label">View</span> para abrir o detalhe completo.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/grc-gaps.png" alt="Gap Analysis page listing non-conforming and partial findings" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Gaps.</strong> Cada resposta não conforme ou parcial torna-se uma lacuna. A coluna <strong>Framework Impact</strong> mostra quais requisitos em cada framework a lacuna toca &mdash; fechar uma lacuna pode elevar vários frameworks ao mesmo tempo.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-frameworks">
    <h2>Página de Frameworks</h2>
    <p>A página de <strong>Frameworks</strong> é seu hub central para visualizar o status de conformidade em todos os frameworks suportados. Ela exibe dados de conformidade orientados por avaliação.</p>

    <h3>Como Usar</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>.</li>
        <li>Selecione uma avaliação no menu suspenso <span class="field-label">Assessment</span>. A página usa por padrão sua avaliação mais recente.</li>
        <li>A página exibe cartões de framework em uma grade. Apenas frameworks com perguntas mapeadas aparecem. Cada cartão mostra <strong>Question Readiness</strong> (o percentual de perguntas mapeadas que são atendidas), pontuação de maturidade e contagens de métricas.</li>
        <li>Clique em um cartão de framework para abrir o relatório detalhado de conformidade.</li>
    </ol>

    <figure class="doc-figure">
        <img src="app/docs/grc-frameworks.png" alt="Compliance Frameworks page with per-framework compliance cards" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Frameworks.</strong> Os blocos superiores contam seus frameworks, prontidão média, total de requisitos e quantos <em>precisam de atenção</em>. Cada cartão mostra o rosca de conformidade de um framework, sua maturidade média e a distribuição Conforming / Partial / Non-Conforming / Perguntas mapeadas. Clique em qualquer cartão para abrir o relatório completo de conformidade daquele framework. O percentual do cartão é a prontidão por perguntas: quantas perguntas mapeadas são atendidas. O relatório conta requisitos, por isso os dois números diferem.</figcaption>
    </figure>

    <h3>Árvore de Requisitos do Framework</h3>
    <p>Cada framework também tem uma lista de requisitos. Para abri-la, abra o relatório de conformidade de um framework e clique em <span class="btn-label">Back to Framework</span>. (Se você ainda não tiver avaliações, clicar em um cartão de framework também abre esta lista.) A lista mostra todos os requisitos do framework com sua referência, título, descrição e os controles mapeados para eles. Administradores e usuários Cyber GRC podem adicionar e editar requisitos aqui.</p>
</div>


<div class="doc-section" id="grc-controls">
    <h2>Controles Internos</h2>
    <p><strong>Controles Internos</strong> são as medidas de segurança específicas que sua organização implementou. Exemplos: "Autenticação Multifator em todos os sistemas", "Backups criptografados diários", "Testes de penetração anuais".</p>

    <h3>Como Criar um Controle</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Internal Controls</span>.</li>
        <li>Clique em <span class="btn-label">+ New Control</span>.</li>
        <li>Preencha os campos:
            <ul>
                <li><span class="field-label">Título</span>: um nome curto (por exemplo, "MFA para todas as contas de usuário")</li>
                <li><span class="field-label">Descrição</span>: o que este controle faz</li>
                <li><span class="field-label">Tipo</span>: Preventivo, Detectivo, Corretivo ou Diretivo</li>
                <li><span class="field-label">Categoria</span>: Técnico, Administrativo ou Físico</li>
                <li><span class="field-label">Status</span>: Planejado, Em Andamento, Implementado ou Não se aplica</li>
                <li><span class="field-label">Responsável</span>: a pessoa responsável (membros dos grupos Administrador e Cyber GRC)</li>
                <li><span class="field-label">Frequência</span>: com que frequência o controle é executado (Contínua, Diária, Semanal, Mensal, Trimestral, Anual ou Ad hoc)</li>
                <li><span class="field-label">Nível de Risco</span>: Baixo, Médio, Alto ou Crítico</li>
            </ul>
        </li>
        <li>Clique em <span class="btn-label">Criar Controle</span>.</li>
        <li>Abra o controle e use <span class="btn-label">Adicionar Mapeamento</span> para vincular os requisitos de framework que ele atende, com cobertura total ou parcial. Um único controle pode cobrir requisitos de vários frameworks.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Benefício Principal &mdash; Mapeamento Entre Frameworks:</strong> Um único controle como "MFA" pode satisfazer requisitos em SOC 2 (CC6.1), ISO 27001 (A.8.5), PCI DSS (8.4.2) e NIST CSF (PR.AC-7) simultaneamente. Mapeie uma vez e cobre todos os frameworks.
    </div>
</div>


<div class="doc-section" id="grc-crosswalk">
    <h2>Crosswalk de Frameworks</h2>
    <p>O <strong>Framework Crosswalk</strong> mostra como a conformidade com um framework fornece automaticamente cobertura para outro. Por exemplo, se você é compatível com SOC 2, quanto da ISO 27001 você já cobre?</p>

    <h3>Como Usar</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Framework Crosswalk</span>.</li>
        <li>Selecione um <span class="field-label">Source Framework</span> (o framework que você já concluiu, ex.: "SOC 2").</li>
        <li>Selecione um <span class="field-label">Target Framework</span> (o framework com o qual deseja comparar, ex.: "ISO 27001").</li>
        <li>Clique em <span class="btn-label">Gerar Correspondência</span>. A página mostra quais requisitos de destino são cobertos pelos seus controles de origem e quais têm lacunas.</li>
    </ol>
</div>


<div class="doc-section" id="grc-evidence">
    <h2>Biblioteca de Evidências</h2>
    <p>A <strong>Evidence Library</strong> é um repositório centralizado para todas as evidências de conformidade da sua organização.</p>

    <h3>Como Fazer Upload de Evidências</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span>.</li>
        <li>Clique em <span class="btn-label">+ Upload Evidence</span>.</li>
        <li>Preencha <span class="field-label">Título</span>, <span class="field-label">Tipo de Evidência</span> (captura de tela, documento, certificado, configuração, relatório etc.), <span class="field-label">Descrição</span> e, se ela vencer, <span class="field-label">Válida Até (opcional)</span>.</li>
        <li>Selecione o arquivo a enviar ou informe um link para o local onde a evidência é guardada.</li>
        <li>Clique em <span class="btn-label">Enviar Evidência</span>. O arquivo é criptografado e armazenado com segurança.</li>
        <li>Depois você pode vincular esta evidência a controles ou respostas de avaliação específicos.</li>
    </ol>

    <h3>Status de Evidências</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>Significado</th></tr>
        <tr><td><strong>Current</strong></td><td>Evidência ativa e válida</td></tr>
        <tr><td><strong>Expired</strong></td><td>Após a data de expiração &mdash; precisa ser atualizada</td></tr>
        <tr><td><strong>Superseded</strong></td><td>Substituída por evidência mais recente</td></tr>
        <tr><td><strong>Expiring Soon</strong></td><td>Válida, mas expira em até 30 dias</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-policies">
    <h2>Gestão de Políticas</h2>
    <p>A página de <strong>Policies</strong> fornece um ciclo de vida completo de políticas &mdash; desde a elaboração até a aprovação, publicação e revisão periódica.</p>

    <h3>Como Criar uma Política</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Policy Management</span> &rarr; <span class="menu-label">Policies</span>.</li>
        <li>Clique em <span class="btn-label">+ New Policy</span>.</li>
        <li>Preencha o título, a categoria (Segurança, Privacidade, Conformidade, Controle de Acesso, Resposta a Incidentes, Continuidade de Negócios, RH, TI, Operações ou Outro) e quantos meses podem passar entre as revisões.</li>
        <li>Escreva o conteúdo da política. A formatação Markdown é aceita. A página o mostra formatado. O responsável recebe um e-mail quando a revisão vence em até 30 dias ou está atrasada, no máximo uma vez por semana.</li>
        <li>Clique em <span class="btn-label">Criar política</span>. A política começa no status <span class="status-label">Rascunho</span>.</li>
        <li>Quando estiver pronta, avance-a por <strong>Análise</strong> &rarr; <strong>Aprovada</strong> &rarr; <strong>Publicada</strong>. Os leitores podem então confirmar a ciência dela.</li>
    </ol>

    <h3>Ciclo de Vida da Política</h3>
    <p><span class="status-label">Draft</span> &rarr; <span class="status-label">Review</span> &rarr; <span class="status-label">Approved</span> &rarr; <span class="status-label">Published</span> &rarr; (Revisão Periódica ou <span class="status-label">Retired</span>)</p><p>Os detalhes de uma política (título, categoria, responsável, frequência de revisão) podem ser alterados sem uma nova versão. Uma nova frequência muda a próxima data de revisão.</p>
</div>


<div class="doc-section" id="grc-audits">
    <h2>Auditorias &amp; Constatações</h2>
    <p>A página de <strong>Audits</strong> gerencia o ciclo de vida completo de auditoria &mdash; desde o planejamento até o trabalho de campo, constatações, remediação e encerramento.</p>

    <h3>Como Criar uma Auditoria</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Audits</span>.</li>
        <li>Clique em <span class="btn-label">+ New Audit</span>.</li>
        <li>Preencha o título, o tipo (Interna, Externa, Certificação, Supervisão, Prontidão), <span class="field-label">Framework</span>, <span class="field-label">Auditor líder</span>, <span class="field-label">Início Planejado</span> e <span class="field-label">Fim Planejado</span>.</li>
        <li>Clique em <span class="btn-label">Criar Auditoria</span>. O relatório de auditoria abre com um texto de modelo; <span class="btn-label">Redigir com IA</span> escreve um rascunho quando há uma plataforma de IA configurada.</li>
    </ol>

    <h3>Registro de constatações</h3>
    <p>As constatações ficam dentro da respectiva auditoria; não há uma página separada de constatações.</p>
    <ol class="steps">
        <li>Abra uma auditoria e clique em <span class="btn-label">Adicionar Constatação</span>.</li>
        <li>Preencha <span class="field-label">Título da Constatação</span>, <span class="field-label">Gravidade</span> (Informativa, Baixa, Média, Alta, Crítica), <span class="field-label">Tipo de Constatação</span> (Não conformidade, Observação, Oportunidade, Ponto forte) e <span class="field-label">Descrição</span>.</li>
        <li>Vincule a constatação a um requisito ou controle relacionado.</li>
        <li>Em <strong>Planos de Remediação</strong>, atribua a correção a uma pessoa com uma data-alvo.</li>
        <li>Acompanhe a constatação até que ela esteja <strong>Verificada e encerrada</strong>, ou registre-a como <strong>Risco aceito</strong>.</li>
    </ol>

    <h3>Status de Auditoria</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>Significado</th></tr>
        <tr><td><strong>Planning</strong></td><td>Definindo escopo, objetivos e cronograma</td></tr>
        <tr><td><strong>Fieldwork</strong></td><td>Testes ativos, revisão de evidências e entrevistas</td></tr>
        <tr><td><strong>Reporting</strong></td><td>Elaboração do relatório de auditoria e documentação das constatações</td></tr>
        <tr><td><strong>Remediation</strong></td><td>As constatações foram relatadas; a equipe está corrigindo os problemas</td></tr>
        <tr><td><strong>Closed</strong></td><td>Todas as constatações resolvidas e auditoria concluída</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-risks">
    <h2>Registro de Riscos</h2>
    <p>O <strong>Risk Register</strong> rastreia os riscos organizacionais com pontuação de probabilidade/impacto, planos de tratamento e links para controles.</p>

    <h3>Como Adicionar um Risco</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Risk Register</span>.</li>
        <li>Clique em <span class="btn-label">+ New Risk</span>.</li>
        <li>Preencha <span class="field-label">Título do Risco</span>, <span class="field-label">Descrição</span> e <span class="field-label">Categoria</span> (Estratégico, Operacional, Financeiro, Conformidade, Reputacional, Tecnologia, Terceiros).</li>
        <li>Defina <span class="field-label">Probabilidade</span> (Rara, Improvável, Possível, Provável, Quase certa) e <span class="field-label">Impacto</span> (Insignificante, Menor, Moderado, Maior, Catastrófico).</li>
        <li>O sistema calcula a <strong>Pontuação de Risco Inerente</strong> (Probabilidade &times; Impacto, em uma escala de 1-25).</li>
        <li>Selecione um <span class="field-label">Tratamento</span>: Aceitar, Mitigar, Transferir ou Evitar.</li>
        <li>Vincule os controles internos que mitigam o risco e informe a <strong>Pontuação de Risco Residual</strong> que permanece. Se ficar em branco, ela é igual à pontuação inerente.</li>
    </ol>
</div>


<div class="doc-section" id="grc-monitors">
    <h2>Monitores Contínuos</h2>
    <p><strong>Continuous Monitors</strong> são verificações automatizadas que validam seus controles de segurança em um cronograma (horário, diário, semanal ou mensal).</p>

    <h3>Como Criar um Monitor</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Continuous Monitors</span>.</li>
        <li>Clique em <span class="btn-label">+ New Monitor</span>.</li>
        <li>Preencha o nome do monitor, o coletor (o que é verificado), com que frequência ele é executado (De hora em hora, Diariamente, Semanalmente, Mensalmente) e as configurações do coletor em JSON. Escolha também a integração da qual ele lê: um monitor não pode ser salvo sem ela.</li>
        <li>Vincule o monitor a um controle interno.</li>
        <li>Salve-o. Um monitor habilitado é executado automaticamente conforme a sua programação; você pode desabilitá-lo a qualquer momento.</li>
        <li>Veja os resultados (Pass, Fail, Error, Warning) e o histórico de execução na página de detalhes do monitor. Para executar uma verificação imediatamente, clique em <span class="btn-label">Run Now</span> nessa página e confirme.</li>
    </ol>
</div>


<div class="doc-section" id="grc-tasks">
    <h2>Caixa de Entrada de Tarefas</h2>
    <p>A <strong>Task Inbox</strong> mostra todas as tarefas de GRC atribuídas a você em todas as avaliações. As tarefas são criadas durante as avaliações para delegar trabalhos como coleta de evidências, remediação, revisões ou documentação. Administradores e a equipe de GRC podem cancelar uma tarefa e reabri-la depois.</p>

    <h3>Como Usar</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Task Inbox</span>.</li>
        <li>Você verá uma lista de tarefas atribuídas a você. Cada tarefa mostra: título, tipo (Evidence Request, Remediation, Review, Documentation, Implementation), prioridade, data de prazo e status.</li>
        <li>Filtre a lista por status ou prioridade e use o nome da <span class="field-label">Avaliação</span> em cada tarefa para ver a que ela pertence.</li>
        <li>Clique em <span class="btn-label">Começar a Trabalhar</span> quando iniciar uma tarefa e em <span class="btn-label">Marcar como Concluída</span> quando ela estiver pronta.</li>
    </ol>
</div>


<div class="doc-section" id="grc-dashboard">
    <h2>Painel GRC</h2>
    <p>O <strong>GRC Dashboard</strong> é o seu centro de comando de conformidade &mdash; uma visão geral em uma única página de toda a sua postura de GRC.</p>

    <h3>O Que o Painel Mostra</h3>
    <ul>
        <li><strong>Visão Geral de Conformidade dos Frameworks</strong> e <strong>Prontidão dos Frameworks</strong>: percentuais de conformidade de cada framework</li>
        <li><strong>Status de Implementação dos Controles</strong>: quantos controles estão implementados e quantos estão planejados</li>
        <li><strong>Evidências Atuais</strong> e <strong>Evidências Expirando (30d)</strong>: evidências válidas e evidências a renovar em breve</li>
        <li><strong>Constatações Abertas</strong> e <strong>Remediação Atrasada</strong>: constatações de auditoria ainda por corrigir</li>
        <li><strong>Políticas com Revisão Pendente</strong>: políticas cuja data de revisão chegou</li>
        <li><strong>Integridade do Monitoramento Contínuo</strong>: status de aprovação e falha dos monitores contínuos</li>
    </ul>

    <h3>Como Acessar</h3>
    <p>Navegue até <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">GRC Dashboard</span>.</p>
</div>


<!-- ================================================================
     TPRM MODULE
     ================================================================ -->
<div class="doc-section" id="tprm-overview">
    <h2>Módulo TPRM: O Que é Gestão de Risco de Terceiros?</h2>
    <p>Toda empresa depende de fornecedores externos &mdash; provedores de nuvem, empresas de folha de pagamento, plataformas de marketing, consultores de TI. Cada fornecedor pode ter acesso aos seus dados ou sistemas. O <strong>TPRM</strong> ajuda você a responder: "Qual é o risco de cada fornecedor e eles estão protegendo nossos dados?"</p>
    <ul>
        <li>Adicione e rastreie todos os seus fornecedores em um só lugar</li>
        <li>Atribua um nível de risco (Tier 1 = maior risco, Tier 3 = menor)</li>
        <li>Envie questionários de segurança (avaliações) para fornecedores</li>
        <li>Pontue fornecedores automaticamente usando serviços externos de classificação de segurança</li>
        <li>Realize análise quantitativa de risco (FAIR) para estimar potenciais perdas financeiras</li>
        <li>Rastreie o risco de 4ª parte (os fornecedores dos seus fornecedores)</li>
        <li>Descubra aplicativos SaaS não gerenciados (Shadow SaaS)</li>
        <li>Verifique os fornecedores em relação à lei de privacidade da Califórnia e mantenha seus contratos, assinaturas e renovações (<a href="#legal-overview">A seção Jurídico</a>)</li>
    </ul>
</div>

<div class="doc-section" id="tprm-add-vendor">
    <h2>Adicionando um Novo Fornecedor</h2>
    <ol class="steps">
        <li>Na barra lateral esquerda, expanda <span class="menu-label">TPRM Module</span> e depois expanda a seção <span class="menu-label">Stakeholders</span>.</li>
        <li>Clique em <span class="menu-label">Nova Solicitação</span>. Isso abre o formulário de integração criado pelo seu administrador. Se houver mais de um, escolha o adequado.</li>
        <li>Responda às perguntas obrigatórias, marcadas no formulário. As mais importantes são:
            <ul>
                <li><strong>Razão social</strong> da empresa</li>
                <li><strong>Domínio principal</strong>, sem https:// (por exemplo, "acmecloud.com"). As classificações de segurança o usam para encontrar o fornecedor</li>
                <li><strong>Contato Principal</strong>: nome, e-mail e telefone</li>
                <li><strong>Dados que o fornecedor vai tratar</strong>: o número de registros de PII, de PII sensíveis (SPII) e de SOX</li>
                <li>Perguntas de <strong>Privacidade da Califórnia (CCPA)</strong>, quando o <a href="#legal-ccpa">módulo CCPA</a> está ativado</li>
            </ul>
        </li>
        <li>Salve o formulário. O fornecedor começa no status <span class="status-label">Rascunho</span>. Consulte <a href="#onboarding-workflow">Integração de Fornecedores</a> para submetê-lo à revisão.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Níveis de Fornecedor Explicados:</strong><br>
        &bull; <strong>Nivel 1 - Critico</strong>: uma violação poderia causar prejuízo financeiro real, ou uma indisponibilidade poderia prejudicar gravemente o negócio. Pontuado novamente todos os meses.<br>
        &bull; <strong>Nivel 2 - Padrao</strong>: algum prejuízo financeiro ou penalidades são possíveis, mas muito menores. Pontuado novamente a cada 90 dias.<br>
        &bull; <strong>Nivel 3 - Baixa Prioridade</strong>: pouco ou nenhum risco de dados e financeiro. Pontuado novamente uma vez por ano.
    </div>
</div>

<div class="doc-section" id="tprm-lifecycle">
    <h2>Ciclo de Vida do Fornecedor</h2>
    <p>Um fornecedor começa como uma solicitação e passa por estes status:</p>
    <p><span class="status-label">Rascunho</span> &rarr; <span class="status-label">Submetido</span> &rarr; <span class="status-label">Em Revisão</span>, <span class="status-label">Revisão com IA</span> ou <span class="status-label">Avaliacao</span> &rarr; <span class="status-label">Aprovada</span> ou <span class="status-label">Rejeitada</span></p>
    <p>Cada status é explicado em <a href="#onboarding-workflow">Integração de Fornecedores</a>. Um fornecedor que você deixa de usar é marcado como <span class="status-label">Inativo</span>. Um fornecedor aprovado é revisado novamente a cada 365 dias: abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Revisões Anuais</span> &rarr; <span class="menu-label">Revisões de Fornecedores</span> para ver quais revisões estão atrasadas ou vencem em breve e clique em <span class="btn-label">Concluir Revisão</span> em um fornecedor para fazer uma delas. Um certificado na aba Documentos de um fornecedor que vence em breve aparece na lista de tarefas Cyber, e os usuários Cyber TPRM recebem um e-mail 30 dias antes do vencimento e outro quando ele vence.</p>
</div>

<div class="doc-section" id="assessment-respondent">
    <h2>Respondente da Avaliação</h2>
    <p>Cada fornecedor pode ter um <strong>Respondente do Questionário</strong> designado -- um contato específico que recebe avaliações de segurança em vez do contato principal do fornecedor.</p>
    <h3>Definindo o respondente</h3>
    <p>Abra a aba <span class="menu-label">Custom Data</span> de um fornecedor e role até a seção <span class="field-label">Questionnaire Respondent</span>. Insira um nome e endereço de e-mail, marque <span class="field-label">Use as the default recipient for this vendor's assessments</span> e salve.</p>
    <p>Quando a caixa de seleção estiver marcada, todas as avaliações futuras enviadas a este fornecedor irão para o e-mail do respondente. O respondente pode ser alterado a qualquer momento; as avaliações em andamento existentes não são afetadas.</p>
    <div class="callout callout-info">
        <strong>Dica:</strong> Use isso quando o questionário de segurança deve ser enviado a um contato técnico específico (ex.: um CISO ou gerente de TI) em vez do endereço de e-mail principal do fornecedor cadastrado.
    </div>
</div>

<div class="doc-section" id="assessment-stakeholder-copy">
    <h2>Enviar Avaliação às Partes Interessadas</h2>
    <p>Ao criar ou reenviar uma avaliação, marque <span class="field-label">Enviar também ao stakeholder</span> para avisar o stakeholder do fornecedor. Cada stakeholder alternativo é listado em <span class="field-label">Enviar também aos stakeholders alternativos:</span> com uma caixa de seleção própria. Nada vem marcado por padrão. O reenvio manda o link por e-mail novamente e o prorroga por 30 dias. Uma avaliação concluída não pode ser reenviada. Para que sua equipe receba um e-mail quando um fornecedor envia uma avaliação, um administrador ativa a opção em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de E-mail</span> &rarr; <strong>Fornecedor</strong> e escolhe Cyber TPRM, endereços específicos ou ambos. Está desativado por padrão.</p>
    <p>Escreva uma observação em <span class="field-label">Para o stakeholder</span> e ele receberá a própria cópia do e-mail com a sua observação em um destaque no topo; o fornecedor nunca a vê. O campo já traz uma observação padrão; se você a apagar, ele é apenas copiado (CC). O questionário em si continua sendo preenchido pelo fornecedor.</p>
</div>

<div class="doc-section" id="tprm-assessments">
    <h2>Avaliações de Fornecedores</h2>
    <p>As avaliações de fornecedores são questionários de segurança enviados aos fornecedores para avaliar a postura de segurança deles. <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Avaliações de Fornecedores</span> &rarr; <span class="menu-label">Todas as Avaliações</span> as lista; <span class="menu-label">Pendentes</span> e <span class="menu-label">Em Andamento</span> mostram as que ainda estão abertas.</p>
    <ol class="steps">
        <li>Abra um fornecedor e vá para a aba <strong>Avaliações</strong>, depois clique em <span class="btn-label">+ Nova Avaliação</span>. Você também pode começar pela página Avaliações de Fornecedores.</li>
        <li>Escolha o <span class="field-label">Tipo de Avaliação</span> e por quanto tempo o link permanece válido, e confira o contato do fornecedor que o receberá.</li>
        <li>Clique em <span class="btn-label">Criar Avaliação</span>. O fornecedor recebe um e-mail com um link para o questionário.</li>
        <li>Depois de enviado, abra-o para revisar as respostas. Em avaliações com regras de lacunas, como o questionário CCPA, as respostas que não atendem ao requisito são listadas como lacunas.</li>
    </ol>
</div>

<div class="doc-section" id="assessment-forms">
    <h2>Formulários de Avaliação: Baixar, Preencher, Importar &amp; Preenchimento Automático por IA</h2>
    <p>Nem todo fornecedor quer responder a um questionário no navegador. Na página de uma avaliação individual (<span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Assessments</span> &rarr; abra uma avaliação) você pode entregar ao fornecedor uma cópia offline, receber de volta um arquivo concluído ou deixar um provedor de IA preencher previamente as respostas a partir dos próprios certificados do fornecedor. Os botões ficam em uma linha perto do topo da avaliação.</p>

    <h3>Baixe a avaliação como um arquivo preenchível</h3>
    <ul>
        <li><span class="btn-label">Transferir formulário para preencher (PDF)</span> &mdash; um formulário PDF preenchível. Cada pergunta se torna um campo de formulário real, para que o fornecedor possa digitar e marcar caixas diretamente no arquivo.</li>
        <li><span class="btn-label">Transferir formulário para preencher (Excel)</span> &mdash; uma planilha <code>.xlsx</code> real que pode ser preenchida no Excel, Google Sheets ou LibreOffice. Perguntas de escolha única recebem menus suspensos na célula, e perguntas condicionais ficam esmaecidas automaticamente quando não se aplicam.</li>
    </ul>
    <div class="callout callout-info">
        <strong>O PDF preenchível agora funciona em qualquer navegador, não apenas no Adobe.</strong> As caixas de seleção carregam aparências embutidas, portanto são exibidas e alternadas no Chrome, Edge e outros visualizadores de PDF integrados (anteriormente funcionavam apenas no Adobe Acrobat/Reader). Um campo de nome digitado rotulado <strong>&ldquo;SIGNATURE (TYPE FULL NAME)&rdquo;</strong> permite que qualquer pessoa assine em qualquer visualizador; os campos de assinatura digital e de data de assinatura exclusivos do Adobe permanecem ocultos exceto no Acrobat/Reader, que pode realmente usá-los.
    </div>

    <h3>Importe uma avaliação concluída (PDF, Excel ou CSV)</h3>
    <p>Quando o fornecedor devolver o arquivo finalizado, clique em <span class="btn-label">Import Completed Assessment</span> e faça o upload. O botão não é exibido quando uma avaliação está concluída ou todas as perguntas foram respondidas. A plataforma detecta o formato automaticamente &mdash; um <strong>PDF</strong>, <strong>Excel (.xlsx)</strong> ou <strong>CSV</strong> concluído &mdash; e mescla as respostas às respostas existentes da avaliação.</p>
    <div class="callout callout-warning">
        <strong>A Referência do arquivo deve corresponder.</strong> Cada arquivo baixado carrega uma <strong>Referência</strong> oculta (o ID da avaliação). Se a Referência estiver ausente ou pertencer a uma avaliação diferente, a importação é recusada e nada é gravado &mdash; portanto as respostas nunca podem cair na avaliação errada.
    </div>

    <h3>Tem um certificado em vez disso?</h3>
    <p>Um fornecedor que preenche uma avaliação pode receber um atalho: se possuir uma certificação relevante, pode enviá-la em vez de responder a todas as perguntas. O prompt <strong>&ldquo;Do you have a Certificate?&rdquo;</strong> agora mostra as <strong>Certificate Upload Instructions</strong> que o autor do modelo escreveu, portanto não se limita mais à ISO 27001 &mdash; um modelo pode convidar um SOC 2 Type 2, ISO 27001 ou qualquer outro certificado. (Os autores de modelos definem esse texto no Template Builder; veja <a href="#admin-templates">Construtor de Modelos de Avaliação</a>.)</p>

    <h3>Preenchimento Automático por IA a partir de Certificações</h3>
    <p>Se o seu administrador configurou um <a href="#admin-ai">provedor de IA</a>, um revisor autorizado pode deixar a IA ler os documentos de certificação enviados pelo fornecedor e preencher previamente o questionário. Clique em <span class="btn-label">&#9889; Auto-Fill from Certifications</span> na página da avaliação.</p>
    <figure class="doc-figure">
        <img src="app/docs/assessment-ai-autofill.png" alt="The Auto-Fill from Certifications button on a vendor assessment" loading="lazy">
        <figcaption><strong>Auto-Fill from Certifications.</strong> Com um provedor de IA configurado, o botão aparece ao lado de <strong>Transferir formulário para preencher (PDF)</strong>, <strong>Transferir formulário para preencher (Excel)</strong> e <strong>Import Completed Assessment</strong>. Ele lê os documentos de certificação atuais do fornecedor e preenche as perguntas que esses documentos respondem.</figcaption>
    </figure>
    <p>Ao clicar, você é lembrado: <em>&ldquo;This will analyze the vendor's certification documents and pre-fill unanswered questions. Existing answers will not be changed.&rdquo;</em> A IA então percorre os certificados do fornecedor e relata, por exemplo, <em>&ldquo;Filled 12 of the 30 questions that apply.&rdquo;</em> Algumas coisas a saber:</p>
    <ul>
        <li><strong>Apenas certificados atuais são usados.</strong> Ela lê os documentos enviados pelo fornecedor cujo tipo é <em>Certification</em> e que estão <strong>ativos e não expirados</strong> (documentos PDF, CSV, Excel e HTML; os mais recentes). Um certificado expirado ou substituído é ignorado.</li>
        <li><strong>Um questionário CCPA também pode ler a política publicada.</strong> Informe a <em>URL da política CCPA</em> ao lado do botão ou anexe uma página salva do navegador como HTML, um PDF ou um arquivo CSV. Cada arquivo é verificado contra vírus antes. Cyber TPRM e Jurídico podem fazer isso; quando o Jurídico executa o preenchimento automático, somente a página e os arquivos anexados são lidos, não os certificados do fornecedor. Se o site recusar a visita deste servidor e o seu provedor de IA for a Anthropic, o leitor de páginas do próprio provedor é usado. As respostas que a política apenas dá a entender são listadas para você verificar.</li>
        <li><strong>Ela apenas preenche espaços em branco.</strong> As perguntas que você já respondeu são deixadas intactas, e ela nunca sobrescreve uma resposta existente.</li>
        <li><strong>Ela responde apenas a partir do que os documentos realmente dizem.</strong> A IA é instruída a não adivinhar; qualquer coisa que ela não possa sustentar com confiança a partir dos documentos é deixada sem resposta para uma pessoa concluir.</li>
        <li><strong>Você mantém o controle.</strong> As respostas preenchidas são salvas e a página recarrega mostrando-as, para que você possa revisar e alterar qualquer resposta antes que a avaliação seja enviada.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Quem pode usá-lo e quando aparece.</strong> O botão é exibido para usuários <strong>Administrators</strong> e <strong>Cyber TPRM</strong> quando um provedor de IA está habilitado e o fornecedor tem pelo menos um documento de certificação atual em arquivo. Em um questionário que pede o endereço da página de política do fornecedor, como o da CCPA, a IA também pode ler essa página, portanto nenhum certificado é necessário, e os usuários <strong>Legal</strong> também têm o botão. Fica oculto em avaliações concluídas.
    </div>
</div>

<div class="doc-section" id="tprm-action-plan">
    <h2>Plano de Ação do Fornecedor</h2>
    <p>A aba <strong>Action Plan</strong> na página de um fornecedor permite que a equipe cibernética agende trabalho de acompanhamento para aquele fornecedor &mdash; contatar o fornecedor, enviar outra avaliação, forçar uma revisão anual &mdash; com uma data de prazo, responsáveis e um conjunto contínuo de notas de status. Um trabalho diário dispara cada ação quando sua data chega e a transforma em uma tarefa rastreada.</p>
    <p>Abra um fornecedor em <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Partes Interessadas</span> &rarr; <span class="menu-label">Integração de Fornecedores</span> e clique na aba <strong>Plano de Acao</strong>. A aba está disponível para usuários <strong>Administradores</strong> e <strong>Cyber TPRM</strong>.</p>

    <h3>Agendando uma ação</h3>
    <ol class="steps">
        <li>Na aba <strong>Action Plan</strong>, clique em <span class="btn-label">+ Create Action</span>.</li>
        <li>Escolha a <span class="field-label">Action</span>: <strong>Contact Vendor</strong>, <strong>Contact Stakeholder</strong>, <strong>Send Assessment</strong> ou <strong>Force Annual Review</strong>. (Se você escolher <strong>Send Assessment</strong>, um seletor de <span class="field-label">Vendor Assessment</span> aparece para que você escolha qual modelo enviar.)</li>
        <li>Defina a <span class="field-label">Due Date</span> &mdash; o dia em que a ação deve disparar.</li>
        <li>Em <span class="field-label">Assign to (Cyber TPRM)</span>, marque um ou mais responsáveis Cyber TPRM. (Se não houver nenhum, a ação recorre ao stakeholder do fornecedor.)</li>
        <li>Opcionalmente, marque <span class="field-label">Email assigned individuals when this action fires</span> e use <span class="field-label">Notification email addresses</span> para enviar a endereços específicos em vez disso &mdash; separados por vírgula. Deixe em branco para usar os e-mails das próprias contas dos responsáveis.</li>
        <li>Escreva uma <span class="field-label">Description</span> (ela é levada para a tarefa que é criada), depois clique em <span class="btn-label">Create Action</span>.</li>
    </ol>

    <h3>O que acontece quando uma ação dispara</h3>
    <p>Cada ação dispara uma vez, na sua data de prazo ou depois dela. Disparar cria uma <strong>Cyber To-Do</strong> vinculada que faz um link direto de volta para esta aba Action Plan, executa a ação (para <strong>Send Assessment</strong> ela envia o questionário por e-mail ao fornecedor; para <strong>Force Annual Review</strong> ela marca a revisão anual como devida) e &mdash; se você habilitou &mdash; envia e-mails aos responsáveis ou aos endereços que você listou.</p>

    <h3>Status de ação</h3>
    <p>Uma ação passa por estes status:</p>
    <p><span class="status-label">Pending</span> &rarr; <span class="status-label">In Progress</span> (definido automaticamente quando dispara) &rarr; <span class="status-label">Completed</span>, ou <span class="status-label">Problem</span> se algo deu errado quando disparou, ou <span class="status-label">Cancelled</span> se você a cancelar antes que dispare. Você pode alterar o status por conta própria a qualquer momento; o trabalho diário nunca sobrescreve um status que você definiu.</p>

    <h3>Notas de status</h3>
    <p>Abra uma ação para adicionar <strong>Status Notes</strong> com data conforme o trabalho avança. Digite uma nota e clique em <span class="btn-label">Add Note</span>. Você pode editar ou excluir suas próprias notas; administradores podem editar ou excluir as de qualquer pessoa. Cada criação, edição e exclusão é registrada em auditoria.</p>

    <div class="callout callout-info">
        <strong>O trabalho &ldquo;Vendor Remediation Schedule&rdquo;.</strong> O trabalho diário que dispara as ações devidas se chama <strong>Vendor Remediation Schedule</strong> e é executado todos os dias às <strong>7:00</strong> por padrão. Os administradores podem habilitá-lo, desabilitá-lo ou reprogramá-lo na página <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>. Se ele estiver desligado, ele se atualiza na próxima vez que for executado, disparando tudo o que se tornou devido nesse meio-tempo.
    </div>
</div>

<div class="doc-section" id="alternate-stakeholders">
    <h2>Partes Interessadas Alternativas</h2>
    <p>Um <strong>stakeholder alternativo</strong> é o substituto do stakeholder de um fornecedor, por exemplo durante as férias.</p>

    <h3>O que um alternativo pode fazer</h3>
    <p>Nos fornecedores aos quais está vinculado, um alternativo pode fazer o que o stakeholder pode: ver e editar o fornecedor, trabalhar em avaliações, observações e casos e concluir a revisão anual. Ele recebe os mesmos lembretes. Um alternativo <strong>não pode</strong>:</p>
    <ul>
        <li>Reatribuir o fornecedor a outro stakeholder</li>
        <li>Transferir o fornecedor na revisão anual</li>
        <li>Adicionar ou remover alternativos</li>
        <li>Abrir os arquivos da aba Documentos do fornecedor</li>
    </ul>

    <h3>Atribuição de um alternativo</h3>
    <ol class="steps">
        <li>Abra a página do fornecedor e clique em <span class="btn-label">Alternativos</span>.</li>
        <li>Na janela <strong>Stakeholders alternativos</strong>, procure o usuário por nome ou e-mail.</li>
        <li>Clique em <span class="btn-label">Adicionar alternativo</span>. Um fornecedor pode ter mais de um, e você os remove na mesma janela.</li>
    </ol>

    <h3>Cópias de avaliações para alternativos</h3>
    <p>Os alternativos podem receber uma cópia do e-mail da avaliação, com uma caixa de seleção por pessoa. Consulte <a href="#assessment-stakeholder-copy">Enviar avaliação ao stakeholder</a>.</p>
</div>

<div class="doc-section" id="tprm-srs">
    <h2>Pontuação SRS (classificações de segurança)</h2>
    <p>A Pontuação SRS atribui a cada fornecedor uma pontuação de segurança externa e automatizada com base na configuração de DNS, SSL/TLS, segurança de e-mail (SPF, DKIM, DMARC), portas abertas e outros indicadores técnicos. Vá para <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Pontuação SRS</span> para ver a pontuação de todos os fornecedores, buscar uma CVE ou pontuar um fornecedor novamente.</p><p>Quando uma fonte de classificação como o UpGuard é desativada, a pontuação que ela deixou é removida de um fornecedor na próxima vez em que ele for pontuado. As pontuações anteriores são mantidas para o relatório de conformidade.</p><p><strong>Quanto foi verificado.</strong> A verificação externa mostra que parte das checagens pôde ser feita. Uma nota exige pelo menos 80%, conforme os pesos definidos em <span class="menu-label">Admin</span>. Com menos, o fornecedor mostra <em>Evidências insuficientes</em>: sem nota, sem luz verde, e nada entra na pontuação combinada nem em uma análise FAIR. Isso acontece quando um domínio só responde por e-mail. A luz nunca fica verde enquanto houver uma vulnerabilidade crítica aberta; verifique-a ou dispense-a se não se aplicar. Quando um fornecedor tem vários domínios, o principal precisa atingir os 80%; o cartão mostra a parte de cada um. Um administrador pode marcar outros domínios como críticos para o negócio na página de pontuação: até que se verifique o suficiente desse domínio, a luz não fica verde. As verificações de e-mail só contam para um domínio que recebe e-mail (tem um registro MX): nele, a falta de um registro SPF ou DMARC reduz a pontuação. Para qualquer outro domínio, a área de e-mail não se aplica e fica de fora.</p>
    <p>Um administrador escolhe a origem das pontuações em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SRS</span>. Uma fonte de classificação fica ativa de cada vez: <strong>UpGuard</strong> (o padrão), <strong>Bitsight</strong>, <strong>SecurityScorecard</strong> ou <strong>Black Kite</strong>, cada uma com a própria aba e a sua própria conta naquela empresa. O <strong>Shodan</strong> pode ser usado junto com ela. Os fornecedores são pontuados novamente conforme uma programação que depende do nível deles. Cada fonte tem sua própria escala: ao mudar para outra, as pontuações atuais são removidas e a nova fonte pontua cada fornecedor novamente; o histórico datado mantém as anteriores.</p>
</div>

<div class="doc-section" id="tprm-fair">
    <h2>Análise FAIR</h2>
    <p>O <strong>FAIR</strong> (Factor Analysis of Information Risk) é um modelo quantitativo de risco que estima a perda financeira provável de um evento de segurança envolvendo um fornecedor.</p>
    <p>Navegue até <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">FAIR Analysis</span> para criar e visualizar análises.</p><p>O painel mostra a perda anual esperada dos seus fornecedores ativos (aprovados), em uma linha separada a dos fornecedores ainda em avaliação, a distribuição de cada grupo por nível de risco e a análise mais recente de cada um. Uma nota de controle só conta quando diz claramente que um controle existe ou está ausente; a página de resultado lista as notas consideradas. Se o impacto nos negócios ficar vazio, uma interrupção conta como $0. Um fornecedor que não mantém registros, não compartilha dados e tem impacto inferior a $10,000 é limitado a $1,000 por ano. Um resultado antigo limitado a $1,000 embora o fornecedor mantenha registros avisa isso: abra-o e envie-o novamente. O valor é uma estimativa pontual, não uma simulação. O limite do seguro do fornecedor é mostrado para comparação e não altera a perda; a cobertura sugerida é um incidente grave ou 3 vezes a perda anual, o que for maior, arredondado para cima até um limite de apólice usual. Um contrato pode exigir outro valor. Se o painel listar análises a enviar novamente, o valor delas foi salvo com uma regra anterior. As três contagens de registros são necessárias para enviar; informe 0 somente se o fornecedor não tiver nenhum. Um certificado ISO 27001 reduz o valor apenas até a data de validade; sem data, ele não conta até que a data seja adicionada. As respostas vêm de todos os questionários concluídos do fornecedor, do mais recente ao mais antigo. Cada salvamento é mantido: a página de resultado lista as versões com seus valores. A <strong>análise assistida</strong>, se um administrador a ativou, permite que a IA explique os valores calculados e liste o que verificar. Ela nunca define nem altera um valor. Administradores, Cyber TPRM e Jurídico veem o total de toda a empresa e as análises de todos sobre fornecedores cadastrados; os demais veem as suas. Somente o autor edita uma análise. Para usar uma nota diferente da indicada pelas pontuações do fornecedor, informe um motivo; ele é salvo com seu nome e mostrado na página de resultado.</p><p>O formulário pergunta se os seus dados são compartilhados com o fornecedor. O limite anual de $1.000 para um fornecedor sem os seus dados só vale após um Não claro. A classificação externa conta uma única vez, na pontuação de segurança.</p><p>O cálculo pergunta em vez de supor. Sem registros e sem <span class="field-label">Business Impact</span>, ele é solicitado (0 é uma resposta válida). Só um <em>Não</em> claro à pergunta sobre compartilhamento conta como não. Quando uma nota cita um controle e também uma exceção ("MFA enforced; no MFA for payroll"), o controle não reduz nada e a página do resultado mostra as duas partes, para que você esclareça. Um certificado ISO 27001 conta do primeiro ao último dia, a menos que o documento diga que não cobre o serviço usado. A página do resultado mostra também a perda anual antes das regras da sua organização, como a do nível do fornecedor, e a lista de versões salvas mostra quanto cada salvamento mudou o valor.</p><p><strong>Confirmar um certificado.</strong> Um certificado ISO 27001 só reduz um valor depois que o Cyber TPRM ou um administrador o abriu e confirmou na guia Documentos do fornecedor. Se as datas ou o arquivo mudarem depois, é preciso confirmá-lo de novo. Ele indica que existe um certificado, não como funciona cada controle. Se a pontuação de segurança ficar em branco, usa-se a nota das pontuações do próprio fornecedor; se não houver nenhuma, ela é solicitada. Um cenário de perda calculado para uma data passada usa as respostas como eram naquela data ou informa que não são mais conhecidas. Uma classificação de uma fonte desativada não conta hoje. O Cyber TPRM e os administradores também podem marcar a caixa no formulário; para os demais, ela só conta com um certificado confirmado.</p>
    <p><strong>Os cenários de perda</strong> são outra forma de ver o risco, ao lado da análise acima, cujos números eles não mudam. Ficam desativados até que um administrador os ative em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Padrões FAIR</span>. Depois disso, administradores, Cyber TPRM e Jurídico encontram <span class="menu-label">Cenários de perda</span> em <span class="menu-label">Módulos</span>.</p><p>Um cenário indica um serviço, uma coisa que poderia acontecer, com que frequência acontece e quanto custa cada evento. Não há taxa embutida: você informa uma e diz de onde ela vem. A página calcula muitos anos simulados e mostra a média, a probabilidade de alguma perda e quanto custam os anos ruins. Cada mudança é uma nova versão. Administradores e Cyber TPRM aprovam uma versão com um motivo; até lá, ela aparece como teste.</p><p>Se a taxa depende da qualidade dos controles do fornecedor, a página de evidências mostra o que dizem questionários, certificados, classificações e suas próprias verificações, o que conta e por que o resto não conta. Constatações que discordam não contam a favor até que alguém decida.</p><p>Escolha vários cenários para vê-los juntos: uma interrupção que atinge vários fornecedores conta então uma só vez. Seus próprios seguros e contratos podem ser descontados do resultado. O seguro de um fornecedor nunca é contado, porque paga ao fornecedor.</p>
    <p>Os <strong>rascunhos</strong> não aparecem no painel FAIR; encontre-os nos relatórios com o filtro de rascunhos. Um rascunho nunca concluído é excluído após 5 dias sem alterações (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>, FAIR Draft Cleanup). Uma análise já concluída antes é mantida.</p>
    <p><strong>Uma análise por fornecedor.</strong> Iniciar uma análise para um fornecedor que já tem uma abre essa análise, e uma importação ou um questionário concluído a atualiza. O autor, os administradores e o Cyber TPRM podem alterá-la; o Legal só pode alterar as próprias. Cada resultado enviado fica no histórico da página de resultado, com quem o salvou. Um rascunho de alterações não mexe no resultado concluído, que continua em uso até o rascunho ser enviado. Os fornecedores que ainda têm várias análises são listados para os administradores no painel FAIR; eles escolhem qual manter, e as outras passam para o histórico dela.</p>
</div>

<div class="doc-section" id="tprm-fourth-party">
    <h2>Risco de 4ª Parte</h2>
    <p>Rastreie os fornecedores dos quais <em>seus fornecedores</em> dependem. Se seu provedor de nuvem usa um subcontratado para armazenamento de dados, isso é um risco de 4ª parte. Na barra lateral, você pode abrir <span class="menu-label">4th Party Risk</span> (concentração de tecnologia), <span class="menu-label">CVE Search</span> e <span class="menu-label">Subprocessors</span>. Está disponível para administradores e usuários Cyber TPRM; auditores podem visualizar, mas não agir.</p>

    <h3>Dispensar um CVE para um fornecedor</h3>
    <p>Se um CVE não se aplica a um fornecedor, abra <span class="menu-label">CVE Search</span>, localize-o e clique no ícone de dispensa na coluna de status. Informe um motivo e confirme. O CVE deixa de contar na pontuação desse fornecedor e não aparece em suas páginas e relatórios. O achado é mantido: clique no X ao lado da etiqueta de dispensa para removê-la, e o CVE volta a contar. As duas ações são gravadas no log de auditoria com o usuário, o fornecedor, o CVE e o motivo.</p>

    <h3>Concentração de subprocessadores</h3>
    <p>Abra <span class="menu-label">Subprocessors</span> para ver a visualização de <strong>Subprocessor Concentration</strong>: cada subprocessador que seus fornecedores declararam e quantos dos seus fornecedores usam cada um. Um subprocessador compartilhado por vários fornecedores é destacado &mdash; essa dependência compartilhada é um risco de concentração da cadeia de suprimentos. (Os subprocessadores são adicionados a um fornecedor a partir da página de detalhes desse fornecedor.)</p>
    <p>Para adicionar vários de uma vez, abra a aba de subprocessadores do fornecedor e clique em <span class="btn-label">Importar CSV</span>. A janela oferece um modelo CSV com as colunas Subprocessor name, Domain e Description. Um subprocessador cujo domínio já é conhecido é vinculado ao fornecedor em vez de ser adicionado de novo, e o resultado lista cada linha.</p>

    <h3>Encontrar quartas partes no DNS público</h3>
    <p>Os registros DNS públicos de um fornecedor mostram muitos dos serviços que ele usa, como e-mail, central de atendimento ou login único. Um administrador ativa a tarefa <strong>Fourth Party Discovery</strong> em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>. Ela verifica cada fornecedor uma vez por semana e envia apenas consultas DNS; os fornecedores não são contatados. Depois, <span class="menu-label">Subprocessadores</span> &rarr; <span class="menu-label">Vistos no DNS</span> lista os serviços com os registros que os indicam. Clique em <span class="btn-label">Adicionar aos subprocessadores</span> ou <span class="btn-label">Descartar</span>; uma empresa já registrada é reutilizada, não adicionada duas vezes. Um achado é um indício, não uma prova, e não muda nenhuma pontuação.</p>
    <p>A lista <span class="menu-label">Tarefas Cibernéticas</span> avisa quando há algo a analisar: um item para tudo o que a primeira rodada encontrou nos fornecedores de nível 1 e, depois, um para cada fornecedor de nível 1 que passe a usar um novo serviço. O item desaparece quando todos os achados são adicionados ou descartados. O número ao lado de <span class="menu-label">Subprocessadores</span> conta os fornecedores de todos os níveis que ainda esperam. Os achados a decidir também aparecem na aba <span class="menu-label">Subprocessadores</span> do fornecedor.</p>

    <h3>Envie uma avaliação a todos que usam um subprocessador</h3>
    <p>Quando um subprocessador concentra risco, você pode pesquisar os fornecedores que dependem dele em uma única ação:</p>
    <ol class="steps">
        <li>Na lista de Subprocessors, clique em <span class="btn-label">Send Assessment</span> na linha daquele subprocessador.</li>
        <li>No seletor de fornecedores, escolha quais dos fornecedores que usam aquele subprocessador devem receber a avaliação (ou <span class="field-label">Select All Visible</span>), depois continue.</li>
        <li>Escolha um <span class="field-label">Assessment Template</span> e uma janela de <span class="field-label">Expires In</span> (14, 30, 60 ou 90 dias), depois clique em <span class="btn-label">Assign Assessment</span>.</li>
    </ol>
    <p>Cada fornecedor selecionado recebe o questionário por e-mail (uma solicitação de informações), e um lembrete é rastreado para que os acompanhamentos saiam automaticamente. Fornecedores sem e-mail em arquivo são ignorados, e qualquer envio que falhe é tentado novamente pelo trabalho de lembrete. O mesmo fluxo <strong>Assign Assessment</strong> está disponível nas visualizações de concentração de tecnologia e de CVE.</p>
</div>

<div class="doc-section" id="tprm-shadow-saas">
    <h2>Descoberta de Shadow SaaS</h2>
    <p>Descubra aplicativos SaaS em uso na sua organização que talvez não tenham sido formalmente aprovados ou avaliados. Vá para <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Shadow SaaS</span>. A lista pode ser preenchida automaticamente pela integração com o <a href="#shadow-saas-grip">Grip</a> ou o <a href="#shadow-saas-hero">Hero</a>, e os aplicativos não autorizados podem ser bloqueados no <a href="#zscaler">Zscaler</a>.</p>
    <p>Com o Grip conectado, Shadow SaaS passa a ser um grupo com estas páginas: <span class="menu-label">Aplicativos</span>, <span class="menu-label">Novos</span>, <span class="menu-label">Segurança de IA</span>, <span class="menu-label">Postura</span>, <span class="menu-label">Detecção e resposta a ameaças de identidade</span> e <span class="menu-label">Solicitações</span>.</p>
</div>

<div class="doc-section" id="shadow-saas-requests">
    <h2>Método de Solicitação Shadow SaaS</h2>
    <p>Quando você encontrar um aplicativo que ninguém aprovou, pode perguntar às pessoas que o usam para que o usam. O <span class="field-label">Método de solicitação de Shadow SaaS</span> decide como: pelo <strong>Grip</strong> ou com os e-mails de solicitação do próprio <strong>FairTPRM</strong>, descritos aqui.</p>
    <h3>Configuração (administradores)</h3>
    <ol class="steps">
        <li>Em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, defina <span class="field-label">Método de solicitação de Shadow SaaS</span> como <strong>FairTPRM</strong> e clique em <span class="btn-label">Salvar método de solicitação</span>.</li>
        <li>Em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de e-mail</span>, abra a aba <strong>Shadow SaaS</strong>. Informe quem é avisado quando um formulário retorna, por quantos dias um link é válido e as opções que o e-mail oferece (até 4 botões). Por padrão, elas são Uso pessoal e Uso comercial. Cada botão abre um formulário do Construtor de modelos.</li>
    </ol>
    <h3>Envio de uma solicitação</h3>
    <ol class="steps">
        <li>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Solicitações</span> e clique em <span class="btn-label">Nova Solicitação</span>.</li>
        <li>Escolha o aplicativo, informe os endereços de e-mail das pessoas que o usam e, se quiser, adicione uma observação. Clique em <span class="btn-label">Enviar solicitação</span>.</li>
        <li>Cada pessoa recebe o próprio link com prazo de validade e escolhe como usa o aplicativo. Um formulário de Solicitação de Usuário termina com uma declaração assinada; um formulário de Integração inicia a integração do aplicativo como fornecedor.</li>
    </ol>
    <h3>Decisão</h3>
    <p>Filtre a lista por <span class="field-label">Aguardando revisão</span>, <span class="field-label">Aguardando o usuário</span>, <span class="field-label">Aprovada</span>, <span class="field-label">Negada</span> ou <span class="field-label">Encerrados</span> e abra uma solicitação para decidir:</p>
    <ul>
        <li><span class="btn-label">Aprovar</span> ou <span class="btn-label">Aprovar e integrar</span>, que também cria um fornecedor em rascunho a partir do aplicativo.</li>
        <li><span class="btn-label">Negar</span>. Uma decisão pode ser revertida depois, com um motivo.</li>
        <li><span class="btn-label">Cancelar</span> uma solicitação que ninguém respondeu; o link dela deixa de funcionar. Os administradores também podem excluir uma solicitação.</li>
    </ul>
</div>

<div class="doc-section" id="shadow-saas-privacy-alerts">
    <h2>Alertas de Privacidade Shadow SaaS</h2>
    <p>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de e-mail</span> e abra a aba <strong>Shadow SaaS</strong> para configurar os alertas de aumento de risco de privacidade.</p>
    <p>Quando habilitado, uma notificação por e-mail é enviada a uma lista de destinatários sempre que a classificação de risco de privacidade avaliada por IA de um aplicativo aumentar. Você pode escolher:</p>
    <ul>
        <li><strong>Qualquer aumento</strong> -- alertar sempre que a classificação aumentar (ex.: Baixo para Médio, ou Médio para Alto).</li>
        <li><strong>Somente para Alto</strong> -- alertar apenas quando a classificação atingir Alto.</li>
    </ul>
    <p>Os destinatários são inseridos como uma lista separada por vírgulas de endereços de e-mail. Isso é útil para equipes de segurança que desejam notificação proativa quando o risco de privacidade de um aplicativo Shadow SaaS piorar.</p>
</div>



<!-- ================================================================
     VENDOR ONBOARDING & PROCUREMENT
     ================================================================ -->
<div class="doc-section" id="onboarding-workflow">
    <h2>Integração de Fornecedor &amp; Integração de Compras</h2>
    <p>Uma <strong>solicitação de integração de fornecedor</strong> é a forma como um novo fornecedor entra na plataforma. Ela passa por uma série de <strong>status</strong> desde o primeiro rascunho até a decisão final. Antes de a equipe cibernética revisar um fornecedor, ele deve primeiro ser <strong>integrado pelo seu processo de compras</strong> e ter um <strong>ID de Fornecedor (VID)</strong> válido. Esta seção explica o porquê e exatamente como funciona.</p>

    <h3>A jornada de integração (status)</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>O Que Significa</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>A solicitação está sendo preenchida. Ainda não foi enviada para revisão.</td></tr>
        <tr><td><span class="status-label">Submitted</span></td><td>A solicitação passou nas verificações de envio e foi enviada para a equipe cibernética.</td></tr>
        <tr><td><span class="status-label">In Review</span></td><td>A equipe cibernética está revisando o fornecedor.</td></tr>
        <tr><td><span class="status-label">AI Review</span></td><td>Os serviços do fornecedor usam IA e está na etapa de revisão dedicada de IA (veja <a href="#ai-review">AI Review</a>).</td></tr>
        <tr><td><span class="status-label">Evaluation</span></td><td>O fornecedor está sendo testado ou avaliado.</td></tr>
        <tr><td><span class="status-label">Approved</span></td><td>O fornecedor foi aprovado e está integrado.</td></tr>
        <tr><td><span class="status-label">Rejected</span></td><td>O fornecedor não foi aprovado.</td></tr>
        <tr><td><span class="status-label">Inactive</span></td><td>O fornecedor não está mais ativo.</td></tr>
    </table>

    <h3>Encontrando suas solicitações de fornecedor</h3>
    <p>Vá para <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Stakeholders</span> &rarr; <span class="menu-label">Vendor Onboarding</span>. Você verá uma lista pesquisável de fornecedores com seu status e ações rápidas. As colunas e ações dependem da sua função: por exemplo, Procurement não vê as colunas de nível nem de pontuação de segurança e tem apenas View. Use as pílulas de filtro no topo (por exemplo <strong>All</strong>, <strong>Approved</strong>, <strong>Review</strong>) para refinar a lista. Use <span class="btn-label">+ New Request</span> para iniciar um novo fornecedor.</p>
    <figure class="doc-figure">
        <img src="app/docs/vendor-onboarding-list.png" alt="Vendor Onboarding Requests list" loading="lazy">
        <figcaption><strong>Lista de Integração de Fornecedores.</strong> Pesquisa, pílulas de filtro e ações por fornecedor. A pílula de filtro <strong>Review</strong> é uma única visualização que combina fornecedores <em>In Review</em> e <em>AI Review</em>.</figcaption>
    </figure>

    <h3 id="procurement-onboarding">As duas coisas que todo fornecedor precisa antes da revisão</h3>
    <p>Abra um fornecedor e veja o cartão de <strong>Vendor Information</strong>. Dois campos controlam se o fornecedor pode ser enviado para revisão cibernética:</p>
    <ul>
        <li><strong>Procurement Onboarding</strong> &mdash; um campo Sim/Não respondendo à pergunta <em>"Este fornecedor concluiu a Integração de Compras?"</em> Deve ser definido como <strong>Yes</strong>.</li>
        <li><strong>Vendor ID (VID)</strong> &mdash; o identificador de 4&ndash;8 dígitos atribuído ao fornecedor pelo seu sistema de compras. Deve ser um número válido de 4&ndash;8 dígitos.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/vendor-info-card.png" alt="Vendor Information card showing Procurement Onboarding and Vendor ID fields" loading="lazy">
        <figcaption><strong>Cartão Informações do Fornecedor.</strong> O <strong>ID de Fornecedor (VID)</strong> e o campo de integração de compras precisam estar preenchidos antes que o fornecedor possa ser submetido. <em>Observação:</em> um modelo de uma versão anterior ainda pode chamar este campo de <strong>"VSU Onboarded"</strong>; é o mesmo campo.</figcaption>
    </figure>

    <h3>Enviando um fornecedor para revisão</h3>
    <ol class="steps">
        <li>Abra o fornecedor na lista <span class="menu-label">Vendor Onboarding</span> (a solicitação deve estar em <strong>Draft</strong>).</li>
        <li>No cartão <strong>Vendor Information</strong>, defina <span class="field-label">Procurement Onboarding</span> como <strong>Yes</strong> e insira um <span class="field-label">Vendor ID (VID)</span> válido (4&ndash;8 dígitos). Salve suas alterações. Os usuários de Procurement podem definir os dois campos.</li>
        <li>Clique em <span class="btn-label">Submit for Review</span>. Você será solicitado a confirmar: <em>"Submit this vendor for review? The vendor must have a valid VID and be onboarded at VSU."</em> Isso vale para o botão na página do fornecedor. Uma solicitação enviada pelo formulário de integração não exige nenhum dos dois, porque um novo fornecedor costuma ser avaliado antes que compras possa criar seu ID de fornecedor.</li>
        <li>Se ambas as verificações passarem, o status muda para <strong>Submitted</strong>; a equipe cibernética vê o fornecedor como enviado. Nenhum e-mail é enviado.</li>
    </ol>
    <div class="callout callout-danger">
        <strong>Se o envio for bloqueado,</strong> você verá uma destas mensagens:
        <ul style="margin:8px 0 0;">
            <li>"Cannot submit: Vendor must be onboarded at VSU before submission. Please complete the onboarding assessment with VSU details." &rarr; defina <strong>Procurement Onboarding</strong> como <strong>Yes</strong>.</li>
            <li>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits). Please complete the onboarding assessment with the VSU Vendor ID." &rarr; insira um <strong>Vendor ID</strong> válido de 4&ndash;8 dígitos.</li>
        </ul>
        Veja <a href="#troubleshooting">Solução de Problemas</a> para saber por que esta regra existe.
    </div>
</div>

<div class="doc-section" id="custom-onboarding">
    <h2>Campos de Integração Personalizados &amp; a Aba Custom Data</h2>
    <p>Os campos padrão de fornecedor (nome, domínio, nível, VAT e assim por diante) cobrem a maior parte das necessidades, mas cada organização acompanha algo a mais. Um modelo de integração pode definir <strong>Campos Personalizados</strong> que não têm uma coluna padrão de fornecedor. Os valores deles são capturados por fornecedor e exibidos na aba <strong>Dados Personalizados</strong> do fornecedor.</p>

    <h3>Onde os valores personalizados ficam: a aba Custom Data</h3>
    <p>Abra um fornecedor em <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Partes Interessadas</span> &rarr; <span class="menu-label">Integração de Fornecedores</span>. Uma aba <strong>Dados Personalizados</strong> fica ao lado das outras abas do fornecedor. Ela sempre contém o Responsável pelo questionário e também lista os valores dos campos personalizados do fornecedor quando o modelo de integração define algum, com a contagem de quantos estão registrados. Faça as alterações e clique no botão de salvar da aba. Os campos são agrupados pela seção do modelo. Usuários que têm permissão para ver um campo, mas não para editá-lo, o veem marcado como <em>(apenas visualizacao)</em>.</p>

    <h3>Definindo um campo personalizado (administradores)</h3>
    <p>Um campo personalizado é apenas uma pergunta em um modelo da categoria <strong>Onboarding</strong> cujo <span class="field-label">Field Name</span> é um que <em>não</em> é uma coluna de fornecedor integrada. Há duas etapas, ambas no Portal Admin:</p>
    <ol class="steps">
        <li><strong>Registre o nome do campo.</strong> Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span>, clique em <span class="btn-label">+ Add Field</span> e adicione seu campo personalizado (letras minúsculas, números e sublinhados; ex.: <code>data_residency_region</code>). Escolha um tipo de coluna (texto, número, data, etc.) e a categoria <span class="field-label">Onboarding</span>.</li>
        <li><strong>Adicione uma pergunta que mapeie para ele.</strong> Em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Template Builder</span>, abra seu modelo de integração, adicione uma pergunta e defina seu <span class="field-label">Field Name</span> para o campo que você acabou de registrar. Veja <a href="#admin-templates">Construtor de Modelos de Avaliação</a>.</li>
    </ol>

    <h3>Novos tipos de campo para respostas mais ricas</h3>
    <p>Além dos tipos existentes de texto, número, data, menu suspenso e rádio, as perguntas (personalizadas ou padrão) agora podem usar:</p>
    <table class="doc-table">
        <tr><th>Tipo</th><th>O que o fornecedor vê</th></tr>
        <tr><td><strong>Checkboxes</strong></td><td>Uma lista de seleção múltipla &mdash; marque cada opção que se aplica.</td></tr>
        <tr><td><strong>Button Group (Multi)</strong></td><td>A mesma seleção múltipla, exibida como uma linha de botões de alternância.</td></tr>
        <tr><td><strong>Phone</strong></td><td>Um número de telefone com um seletor de código de país &amp; bandeira (veja <a href="#question-types">Tipos de Pergunta Telefone &amp; VAT</a>).</td></tr>
        <tr><td><strong>VAT Number</strong></td><td>Um número de IVA da UE com dupla entrada e validação VIES ao vivo (veja <a href="#question-types">Tipos de Pergunta Telefone &amp; VAT</a>).</td></tr>
    </table>
    <p>Os equivalentes de seleção única (<strong>Dropdown</strong>, <strong>Radio Buttons</strong>, <strong>Button Group</strong>) continuam disponíveis. Os tipos de seleção múltipla precisam de uma lista de <span class="field-label">Options</span> (uma por linha).</p>

    <h3>Controlando quem pode ver e editar um campo (controle por função)</h3>
    <p>Em modelos de integração, cada seção e pergunta <strong>personalizada</strong> carrega dois controles de função, para que você possa manter campos sensíveis longe de pessoas que não deveriam vê-los:</p>
    <ul>
        <li><span class="field-label">Visible to Roles</span> &mdash; quais funções podem <em>ver</em> o campo.</li>
        <li><span class="field-label">Visible and Editable Roles</span> &mdash; quais funções podem <em>editá-lo</em>.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Os campos personalizados são privados por padrão.</strong> Ao contrário de uma pergunta padrão, um campo personalizado fica oculto até que você conceda uma função. Até que uma função seja concedida, apenas superadministradores podem vê-lo ou editá-lo. Um campo que um visualizador não tem permissão para ver é deixado de fora da aba Custom Data, da página do fornecedor, da exportação CSV e da API para aquela pessoa. (Esse padrão de somente-concessão se aplica a campos personalizados; as perguntas padrão de integração nunca são controladas dessa forma.)
    </div>
    <p>Tanto a concessão de uma seção quanto a concessão de uma pergunta devem permitir uma pessoa antes que ela veja aquela pergunta, para que você possa ocultar uma seção inteira ou apenas campos individuais dentro dela.</p>

    <h3>Valores personalizados em exportações e na API</h3>
    <ul>
        <li><strong>Exportação CSV.</strong> Na lista <span class="menu-label">Vendor Onboarding</span>, <span class="btn-label">Export CSV</span> (administradores e Cyber TPRM) agora adiciona uma coluna por campo personalizado, nomeada <code>custom:&lt;field_name&gt;</code>, ao lado das colunas padrão.</li>
        <li><strong>REST API.</strong> A resposta de fornecedor único (<code>GET /vendors/{id}</code>) inclui um array <code>custom_onboarding_data</code>; cada entrada tem <code>field_name</code>, <code>label</code>, <code>value</code>, <code>type</code>, <code>section</code> e <code>template_name</code>.</li>
    </ul>
    <p>Ambos leem do mesmo lugar que a aba Custom Data e respeitam a mesma visibilidade por função &mdash; um campo que o solicitante (ou o dono da chave de API) não pode ver é apagado ou omitido.</p>
</div>

<div class="doc-section" id="ai-review">
    <h2>Revisão de IA para Fornecedores</h2>
    <p>Alguns fornecedores prestam serviços que usam inteligência artificial. Esses fornecedores podem trazer riscos diferentes, por isso um status específico de <strong>Revisão com IA</strong> os acompanha separadamente durante o processo de revisão.</p>

    <h3>Como um fornecedor entra em AI Review</h3>
    <p>No cartão <strong>Vendor Information</strong> há um campo <span class="field-label">Services Use AI</span>. Quando este está definido como <strong>Yes</strong>, um revisor autorizado (um usuário <strong>Cyber TPRM</strong> ou <strong>Administrator</strong>) vê um link <span class="btn-label">Force AI Review</span> diretamente abaixo daquele campo.</p>
    <ol class="steps">
        <li>Abra o fornecedor e confirme que <span class="field-label">Services Use AI</span> está definido como <strong>Yes</strong>.</li>
        <li>Clique em <span class="btn-label">Force AI Review</span>. Confirme o prompt: <em>"Force this vendor into AI Review?"</em></li>
        <li>O status do fornecedor muda para <strong>AI Review</strong>.</li>
    </ol>
    <div class="callout callout-info">
        <strong>Por que o link pode não aparecer?</strong> O link <strong>Force AI Review</strong> só aparece quando (1) você tem permissão para aprovar, (2) <strong>Services Use AI</strong> é <strong>Yes</strong> e (3) o fornecedor ainda não está em AI Review. Se não for Yes, defina-o primeiro no fornecedor.
    </div>
    <p>Na página de <a href="#procurement-cyber-status">Procurement Cyber Status</a> e no filtro <strong>Review</strong> da lista de fornecedores, fornecedores em <strong>In Review</strong> e <strong>AI Review</strong> são exibidos juntos &mdash; portanto nada em revisão fica oculto apenas porque está sendo revisado com IA.</p>
</div>

<div class="doc-section" id="procurement-cyber-status">
    <h2>Status Cibernético de Compras</h2>
    <p>A página de <strong>Cyber Status</strong> dá à <strong>equipe de compras</strong> uma visão simples e sempre atualizada de quais fornecedores a equipe cibernética está revisando e qual é a última informação sobre cada um &mdash; sem precisar de acesso às ferramentas de segurança completas. A equipe cibernética publica atualizações curtas com data; compras as lê aqui (e em um e-mail semanal).</p>
    <p>Abra em <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Procurement</span> &rarr; <span class="menu-label">Cyber Status</span>. Disponível para usuários <strong>Procurement</strong>, <strong>Legal</strong>, <strong>Cyber TPRM</strong> e <strong>Administrator</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status.png" alt="Procurement Cyber Status page" loading="lazy">
        <figcaption><strong>Procurement &rarr; Cyber Status.</strong> Lista todos os fornecedores com status <em>In Review</em> ou <em>AI Review</em>, com o número de atualizações e a data da atualização mais recente. Quando nenhum fornecedor está em revisão, a tabela é substituída por uma mensagem "No vendors in review".</figcaption>
    </figure>

    <h3>Lendo o histórico de atualizações de um fornecedor</h3>
    <ol class="steps">
        <li>Clique no nome de um fornecedor na tabela <strong>Vendors in Review</strong>.</li>
        <li>O painel de <strong>Procurement Update History</strong> abre, mostrando cada atualização da mais recente para a mais antiga: data e hora, quem a escreveu, o status do fornecedor naquele momento e a nota em si.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status-updates.png" alt="Procurement Update History for a vendor in review" loading="lazy">
        <figcaption><strong>Histórico de atualizações de um fornecedor.</strong> Clicar no nome de um fornecedor abre seu <strong>Procurement Update History</strong>. Cada entrada mostra a data e hora, o autor, um distintivo para o status do fornecedor quando a nota foi escrita e a nota da equipe cibernética &mdash; para que compras possa ver exatamente onde cada revisão está. Históricos longos são paginados com o controle <em>Show&nbsp;per&nbsp;page</em>.</figcaption>
    </figure>

    <h3>Para revisores cibernéticos: publicando uma atualização para compras</h3>
    <p>Usuários Cyber TPRM e admins podem publicar uma atualização para um ou mais fornecedores de uma só vez:</p>
    <ol class="steps">
        <li>Na página <strong>Cyber Status</strong>, marque a caixa de seleção ao lado de cada fornecedor que deseja atualizar.</li>
        <li>Clique em <span class="btn-label">Provide Procurement with Update</span>.</li>
        <li>Na janela <strong>Provide Procurement with Update</strong>, digite sua nota na caixa <span class="field-label">Update</span>.</li>
        <li>Opcionalmente, use <span class="field-label">Change status</span> para avançar o(s) fornecedor(es) (por exemplo para <strong>Evaluation</strong>, <strong>Approved</strong> ou <strong>Rejected</strong>). Deixe em <em>Keep current status</em> para apenas adicionar uma nota.</li>
        <li>Clique em <span class="btn-label">Save Update</span>. A atualização é registrada para cada fornecedor selecionado.</li>
    </ol>

    <h3>O e-mail semanal de resumo para compras</h3>
    <p>Para manter compras informada sem que ninguém precise fazer login, a plataforma pode enviar por e-mail um <strong>resumo semanal</strong> listando todos os fornecedores em revisão junto com sua atualização mais recente. Por padrão, isso é enviado <strong>toda segunda-feira às 7:00</strong>.</p>
    <ol class="steps">
        <li>Um administrador vai a <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>, clica na aba <strong>Procurement</strong> e encontra as opções de <strong>Procurement Update Digest</strong>.</li>
        <li>Defina <span class="field-label">Enable Procurement Digest</span> como <strong>Enabled</strong> e insira um ou mais endereços de e-mail em <span class="field-label">Digest Recipients</span> (separados por vírgulas).</li>
        <li>Clique em <span class="btn-label">Save Settings</span>. Você também pode enviar um imediatamente com <span class="btn-label">Send digest now</span> para testá-lo.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-scheduler.png" alt="Admin Scheduler showing the Procurement Update Digest job" loading="lazy">
        <figcaption><strong>Admin &rarr; Scheduler.</strong> O trabalho <strong>Procurement Update Digest</strong> (perto do final da lista) é executado semanalmente. O Scheduler é onde os admins habilitam, desabilitam e programam todos os trabalhos automatizados.</figcaption>
    </figure>
</div>

<!-- ================================================================
     INTEGRATIONS: GRIP, HERO, ZSCALER
     ================================================================ -->
<div class="doc-section" id="shadow-saas-grip">
    <h2>Integração Grip Shadow SaaS</h2>
    <p>"Shadow SaaS" significa aplicativos em nuvem usados pelos funcionários que nunca foram formalmente aprovados. A <strong>Grip Security</strong> é um serviço que descobre esses aplicativos. Conecte sua conta do Grip e a plataforma importa automaticamente os aplicativos que o Grip encontra, junto com o número de pessoas que usam cada um, uma pontuação de risco e alertas de segurança, e os lista na sua página de <a href="#tprm-shadow-saas">Shadow SaaS</a>.</p>
    <p>É configurado por um administrador em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> na aba <strong>Grip</strong>. Grip é um dos dois provedores de Shadow SaaS (o outro é o <a href="#shadow-saas-hero">Hero</a>); apenas um pode ser habilitado por vez.</p>

    <h3>Conectando o Grip (passo a passo)</h3>
    <ol class="steps">
        <li>No Grip, crie um <strong>token de API</strong> e anote a URL base do seu locatário (termina em <code>/public/saas</code>, por exemplo <code>https://tenant.dep.grip.security/public/saas</code>).</li>
        <li>Na plataforma, vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> e encontre o cartão <strong>Grip Security Connection</strong>.</li>
        <li>Marque <span class="field-label">Enable Grip Security integration</span>.</li>
        <li>Cole a URL do seu locatário em <span class="field-label">Server (Tenant Base URL)</span> e seu token em <span class="field-label">API Token</span>.</li>
        <li>Clique em <span class="btn-label">Save Configuration</span> e depois em <span class="btn-label">Test Connection</span> para confirmar. Uma mensagem de sucesso parece com <em>"Connected to Grip — sample returned 1 record(s)"</em>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grip-card.png" alt="Grip Security Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Grip Security Connection.</strong> Insira a URL do seu locatário e o token de API, salve e teste.</figcaption>
    </figure>

    <h3>Mantendo atualizado automaticamente</h3>
    <p>Use o cartão compartilhado de <strong>Scheduled Rehydration</strong> (abaixo das abas de provedores) para atualizar os dados do provedor habilitado em um cronograma. Marque <span class="field-label">Enable scheduled rehydration</span> e insira um <span class="field-label">Schedule (cron expression)</span> &mdash; por exemplo <code>0 2 * * *</code> para diariamente às 2&nbsp;AM; o cartão mostra um resumo em linguagem simples do que você digitou. O trabalho é instalado automaticamente no agendador do sistema (sem etapas manuais no servidor) e sobrevive a reinicializações. Você também pode clicar em <span class="btn-label">Run Now</span> para atualizar imediatamente. O mesmo cronograma serve qualquer provedor (Grip ou Hero) que esteja habilitado no momento.</p>

    <h3>O que você verá depois</h3>
    <p>Os aplicativos descobertos aparecem na página <span class="menu-label">Shadow SaaS</span> como entradas <strong>Pending</strong> com uma pontuação de risco (exibida em uma escala de 1&ndash;5), categoria e número de usuários. Em um aplicativo Pending você pode usar <strong>Deny</strong> (marcá-lo como não autorizado e opcionalmente bloqueá-lo no Zscaler) ou <strong>Dismiss</strong> (dispensá-lo). Para integrar aplicativos como fornecedores, marque-os e clique em <span class="btn-label">Onboard Selected</span>. Um aplicativo que você negou mostra um botão <strong>Allow</strong>, que o integra como fornecedor e remove o bloqueio do Zscaler. Enquanto o Grip estiver conectado, o botão Dismiss se chama <strong>Tolerate</strong> e o status mostra <strong>Tolerated</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/shadow-saas.png" alt="Shadow SaaS list page" loading="lazy">
        <figcaption><strong>A página Shadow SaaS.</strong> Aplicativos descobertos e importados com seus riscos e ações. Aplicativos integrados como fornecedores são ignorados em sincronizações futuras, e qualquer um que você dispensar ou tolerar permanece assim, a menos que seu estado seja alterado no Grip.</figcaption>
    </figure>

    <h3>Fonte de dados Live vs. Local (em cache)</h3>
    <p>No cartão Grip Security Connection, <span class="field-label">Data source</span> controla de onde as páginas do Grip leem:</p>
    <ul>
        <li><strong>Live</strong> &mdash; chama a API do Grip para cada página. Sempre atual, mas mais pesado sobre a API.</li>
        <li><strong>Local (Hydrated/cached)</strong> &mdash; serve a partir da cópia dos dados do Grip mantida no banco de dados da plataforma. Mais leve sobre a API. No modo Local, cada sincronização <strong>atualiza totalmente</strong> essa cópia; entre sincronizações, as páginas servem a partir do instantâneo em vez de chamar o Grip.</li>
    </ul>

    <h3>Acompanhando e controlando uma sincronização</h3>
    <p>Enquanto uma sincronização está em execução, o cartão <strong>Last Sync</strong> mostra uma leitura de progresso ao vivo &mdash; <em>&ldquo;Hydrating per-app rosters &mdash; NN% (D / T apps)&rdquo;</em> &mdash; acima de um botão <span class="btn-label">Stop Sync</span> que cancela a execução de forma cooperativa. Para apagar totalmente os dados do Grip servidos localmente, use <span class="btn-label">Truncate Data</span> no mesmo cartão: ele limpa as tabelas espelho do Grip, as linhas do Grip na lista de Shadow SaaS e a telemetria do Grip gravada nos registros de fornecedores (a aba SaaS Data). Seu histórico de sincronização é mantido, e a próxima sincronização re-hidrata tudo a partir do Grip.</p>

    <h3>Classificação SecurityScorecard (SSC)</h3>
    <p>Quando o Grip está conectado, uma coluna <strong>SSC</strong> mostra a nota em letra do <strong>SecurityScorecard</strong> (A&ndash;F) de cada aplicativo ou fornecedor na lista de Shadow SaaS e na lista SRS de fornecedores, e na aba SaaS Data do fornecedor. Ela aparece apenas enquanto o Grip está habilitado.</p>

    <h3>A aba &ldquo;SaaS Data&rdquo; do fornecedor</h3>
    <p>Quando um fornecedor corresponde a um aplicativo descoberto pelo Grip, uma aba <strong>SaaS Data</strong> somente leitura aparece na página desse fornecedor, exibindo a telemetria do Grip coletada durante a sincronização sem sair do fornecedor: <strong>First Discovered</strong>, <strong>Active Accounts</strong> (um link para a lista de usuários afetados), <strong>Last Known Usage</strong>, classificação do aplicativo, a nota <strong>Security Scorecard</strong>, categoria, profundidade de IA, sinais de conformidade e suporte a SAML/MFA.</p>

    <h3>Alertas de violação do Grip</h3>
    <p>O Grip também pode alimentar incidentes de segurança na plataforma. Marque <span class="field-label">Flow Grip breach information into Breach / Cyber Alerts</span> no cartão de conexão e os alertas &ldquo;Security Incident Detected&rdquo; do Grip são gravados na sua lista de <a href="#breach-alerts">Alertas de Violação / Cibernéticos</a> a cada sincronização. (Isso também requer que o recurso de Alertas de Violação / Cibernéticos esteja habilitado em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>.)</p>
    <div class="callout callout-info">
        <strong>Os dados pessoais são criptografados em repouso.</strong> Nomes, endereços de e-mail e outros detalhes pessoais nos dados do Grip em cache são criptografados no banco de dados e descriptografados apenas quando exibidos no aplicativo ou retornados pela API. Isso é automático e não requer configuração.
    </div>
</div>

<div class="doc-section" id="posture-management-role">
    <h2>Função de Gerenciamento de Postura (Grip)</h2>
    <p>O Grip verifica as configurações de segurança dos seus tenants SaaS conectados, por exemplo um tenant do Okta ou um tenant do Microsoft 365, e os resultados aparecem em <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Módulos</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Postura</span> &rarr; <span class="menu-label">Gerenciamento de postura</span>. O grupo <strong>Gerenciamento de postura</strong> permite dar a alguém acesso à postura somente dos tenants <em>escolhidos</em>. Um administrador do Okta, por exemplo, pode ver a postura do tenant do Okta sem ver mais nada na plataforma. O grupo é oferecido somente enquanto a <a href="#shadow-saas-grip">integração com o Grip</a> está habilitada.</p>

    <h3>O que um usuário de Posture Management vê</h3>
    <ul>
        <li><strong>Gerenciamento de postura</strong> somente dos seus tenants: a pontuação de postura, os cartões de tenant e de domínio de segurança, a lista de verificações e as ocorrências de cada verificação. Uma verificação de qualquer outro tenant não pode ser aberta.</li>
        <li><strong>ITDR</strong> (ameaças de identidade) somente dos seus tenants. O Grip não informa de qual tenant veio uma ameaça, portanto uma ameaça só é exibida quando exatamente um tenant conectado é do mesmo produto (por exemplo, uma ameaça do Azure AD e o único tenant Microsoft 365). Uma ameaça que possa pertencer a mais de um tenant fica oculta para eles.</li>
        <li>Nenhuma outra página do Shadow SaaS. Um usuário cujo único grupo é Posture Management vai direto para o Gerenciamento de postura após fazer login.</li>
        <li>Eles não podem atualizar dados do Grip nem isentar ocorrências por conta própria; podem <strong>solicitar</strong> uma isenção (veja abaixo).</li>
    </ul>
    <p>Usuários Administrator, Cyber TPRM e Auditor continuam vendo todos os tenants, exatamente como antes.</p>

    <h3>Concedendo acesso a tenants (passo a passo)</h3>
    <ol class="steps">
        <li>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> e clique no botão <span class="btn-label">Grupos</span> na linha do usuário.</li>
        <li>Marque <span class="field-label">Posture Management</span>. Uma lista dos <strong>tenants SaaS conectados</strong> aparece abaixo dos grupos. São os tenants para os quais o Grip informa verificações de postura, com o produto e o número de verificações de cada tenant.</li>
        <li>Marque os tenants que este usuário pode ver, por exemplo <em>Okta SSPM</em> e <em>O365</em>.</li>
        <li>Clique em <span class="btn-label">Guardar Atribuições</span>. A alteração é registrada no log de atividades.</li>
    </ol>
    <p>Para alterar os tenants depois, abra a mesma caixa de diálogo e marque ou desmarque-os. Remover o usuário do grupo também remove seu acesso aos tenants. Se nenhum tenant aparecer, execute primeiro uma sincronização do Grip: os tenants são listados assim que o Grip retornar verificações de postura.</p>

    <h3>Solicitando e aprovando isenções</h3>
    <p>Uma isenção indica que uma ocorrência é um risco aceito, de modo que ela deixa de contar contra a pontuação de postura. Usuários de Posture Management podem solicitar uma; somente um aprovador pode concedê-la.</p>
    <ol class="steps">
        <li>O usuário abre uma verificação, marca as ocorrências, escreve uma <span class="field-label">Justificativa</span>, opcionalmente define uma data de expiração e clica em <span class="btn-label">Pedir isenção das selecionadas</span>.</li>
        <li>As ocorrências mostram <strong>A aguardar aprovação</strong>. Uma solicitação ainda não altera nada: a verificação mantém seu status e a pontuação permanece inalterada. O usuário pode <span class="btn-label">Retirar</span> uma solicitação pendente.</li>
        <li>Os aprovadores (Administrator e Cyber TPRM) veem <strong>Pedidos de isenção a aguardar a sua aprovação</strong> na página Gerenciamento de postura e uma contagem ao lado de Gerenciamento de postura na barra lateral. Eles abrem a verificação e clicam em <span class="btn-label">Aprovar</span>, ou em <span class="btn-label">Rejeitar</span> com um motivo opcional.</li>
        <li>Na aprovação, a plataforma primeiro confirma que o Grip ainda informa a ocorrência e que a data de expiração ainda é válida, e então cria a isenção. A isenção mostra quem a solicitou. Se o Grip não informar mais a ocorrência, a solicitação é encerrada.</li>
    </ol>
    <p>Os usuários veem o resultado de suas solicitações, e qualquer motivo informado, em <strong>Os seus pedidos de isenção</strong> na página Gerenciamento de postura.</p>

    <h3>Notificações por e-mail</h3>
    <p>Quando o e-mail está habilitado, cada nova solicitação é enviada por e-mail a todos os aprovadores que podem ver todos os tenants, e cada decisão é enviada por e-mail de volta à pessoa que solicitou. Retirar uma solicitação não envia nada. Os e-mails citam a verificação e o tenant e trazem um link para a verificação, mas nunca citam a ocorrência em si, porque ocorrências podem identificar pessoas. O texto é editado em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de E-mail</span> &rarr; <strong>Shadow SaaS</strong> (modelos <em>Posture Waiver Requested</em> e <em>Posture Waiver Decided</em>).</p>
    <p>Para deixar de enviar estes e-mails, desmarque <span class="field-label">Enviar e-mails de isenção de postura</span> na mesma aba. Os pedidos e as aprovações continuam funcionando; apenas os e-mails deixam de ser enviados.</p>
    <p>Para enviar os novos pedidos a endereços específicos, por exemplo uma caixa compartilhada, insira-os em <span class="field-label">Destinatários dos pedidos de isenção</span> na mesma aba, separados por vírgulas. Se esse campo estiver vazio, cada aprovador que vê todos os tenants recebe o e-mail. Os e-mails de decisão vão sempre para o requerente.</p>

    <h3>Permissões na página Grupos ACL</h3>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Grupos ACL</span> mostra uma seção <strong>Gerenciamento de postura (Grip)</strong> com três permissões:</p>
    <table class="doc-table">
        <tr><th>Permissão</th><th>O que permite</th></tr>
        <tr><td><code>posture.view</code></td><td>Ver o Gerenciamento de postura e o ITDR dos tenants concedidos ao usuário</td></tr>
        <tr><td><code>posture.waiver_request</code></td><td>Solicitar isenções para ocorrências desses tenants</td></tr>
        <tr><td><code>posture.waiver_approve</code></td><td>Aprovar ou rejeitar solicitações de isenção</td></tr>
    </table>
    <p>O grupo Posture Management tem visualização e solicitação; Administrator e Cyber TPRM têm as três; Auditor tem visualização. Os grupos integrados não podem ser alterados, mas você pode criar um grupo personalizado e conceder-lhe essas permissões. Um grupo personalizado com <code>posture.view</code> também recebe a lista de tenants na caixa de diálogo Grupos.</p>

    <h3>Cartão do painel</h3>
    <p>Com o Grip conectado, o painel pode mostrar um cartão <strong>Gerenciamento de postura</strong> com a pontuação de postura, o número de verificações com falha e o número de tenants conectados. Os aprovadores também veem quantas solicitações de isenção estão aguardando; os demais usuários veem quantas verificações de alta gravidade estão falhando. Usuários de Posture Management veem os números apenas dos seus próprios tenants. Escolha quais cartões aparecem em <span class="menu-label">Profile</span> &rarr; <strong>Módulos do Painel</strong> (até 10).</p>
</div>

<div class="doc-section" id="shadow-saas-hero">
    <h2>Integração Hero Shadow SaaS</h2>
    <p>A <strong>HERO Security</strong> é um provedor alternativo de Shadow SaaS. Em vez do Grip, você pode conectar uma conta HERO e a plataforma puxa os fornecedores que o HERO descobre &mdash; com seu status, uma pontuação de risco, o contato mais ativo e uma contagem de usuários &mdash; para a mesma lista de <a href="#tprm-shadow-saas">Shadow SaaS</a>. Grip e Hero são <strong>mutuamente exclusivos</strong>: habilitar o Hero desabilita automaticamente o Grip (e vice-versa), portanto a lista é sempre alimentada por exatamente um provedor.</p>
    <p>É configurado por um administrador em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> na aba <strong>Hero</strong>.</p>

    <h3>Conectando o Hero (passo a passo)</h3>
    <ol class="steps">
        <li>No painel de administração do HERO, crie um <strong>cliente de API</strong> e copie seu <strong>Client ID</strong> e <strong>Client Secret</strong> (o segredo é exibido apenas uma vez).</li>
        <li>Na plataforma, vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> e abra a aba <strong>Hero</strong> para encontrar o cartão <strong>HERO Security Connection</strong>.</li>
        <li>Marque <span class="field-label">Enable HERO Security integration</span> (isso desativa o Grip).</li>
        <li>Deixe <span class="field-label">Server (Base URL)</span> como <code>https://api.herosecurity.ai/stable</code> salvo indicação em contrário, e cole seu <span class="field-label">Client ID</span> e <span class="field-label">Client Secret</span>.</li>
        <li>Clique em <span class="btn-label">Save Configuration</span> e depois em <span class="btn-label">Test Connection</span>. Uma mensagem de sucesso parece com <em>"Connected to HERO — sample returned 1 record(s)"</em>.</li>
    </ol>

    <h3>O que você verá depois</h3>
    <p>Os fornecedores do HERO aparecem na página <span class="menu-label">Shadow SaaS</span> da mesma forma que os aplicativos do Grip &mdash; como entradas <strong>Pending</strong> nas quais você pode usar Deny ou Dismiss, ou que pode integrar como fornecedores com <span class="btn-label">Onboard Selected</span>. Para cada fornecedor a plataforma registra:</p>
    <ul>
        <li><strong>Pontuação de Risco (1&ndash;5)</strong> &mdash; derivada do problema de segurança aberto mais grave que o HERO tem para aquele fornecedor (critical&nbsp;=&nbsp;5 a low&nbsp;=&nbsp;2; fornecedores sem problemas abertos ficam sem pontuação). Esta é a mesma escala de 1&ndash;5 que o Grip usa.</li>
        <li><strong>Relationship Manager</strong> &mdash; o contato observado mais ativo do fornecedor (o usuário com maior atividade de e-mail).</li>
        <li><strong>Número de Usuários</strong> &mdash; quantos usuários foram observados interagindo com o fornecedor.</li>
        <li><strong>Tipo de Risco</strong> &mdash; um resumo dos sinais de engajamento do HERO (autorização, atividade, engajamento comercial) e a contagem de problemas abertos.</li>
    </ul>
    <p>Algumas colunas fornecidas por outras fontes (categoria do aplicativo, suporte a MFA, histórico de violações, volumes de tráfego, compartilhamento de arquivos) não fazem parte da API do HERO, portanto permanecem em branco para linhas Hero.</p>

    <div class="callout callout-info">
        <strong>Atenção ao tempo de sincronização.</strong> O HERO retorna seus dados por fornecedor e limita a taxa de requisições, portanto uma atualização completa de um locatário grande pode levar vários minutos em segundo plano. O trabalho agendado e o "Run Now" ambos se ajustam automaticamente para permanecer dentro dos limites do HERO.
    </div>
</div>

<div class="doc-section" id="zscaler">
    <h2>Integração de Bloqueio Zscaler</h2>
    <p>O <strong>Zscaler</strong> é um serviço de segurança web que pode bloquear o acesso a sites. Com esta integração, quando você <strong>Deny</strong> um aplicativo não autorizado na página Shadow SaaS, a plataforma pode adicionar automaticamente o domínio web desse aplicativo a uma lista de bloqueio na sua conta Zscaler &mdash; para que as pessoas não possam mais acessá-lo. Clicar em <strong>Allow</strong> posteriormente integra o aplicativo como fornecedor e remove o bloqueio.</p>
    <p>É configurado por um administrador em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, no cartão <strong>Zscaler Connection</strong>.</p>

    <h3>Conectando o Zscaler (passo a passo)</h3>
    <ol class="steps">
        <li>No Zscaler (ZIdentity), crie um <strong>cliente de API</strong> e copie seu <strong>Client ID</strong> e <strong>Client Secret</strong>. Anote seu <strong>domínio personalizado</strong> (a parte antes de <code>.zslogin.net</code>).</li>
        <li>No ZIA, crie (ou selecione) uma <strong>categoria de URL personalizada</strong> à qual os domínios bloqueados serão adicionados, e anote seu nome exato.</li>
        <li>No cartão <strong>Zscaler Connection</strong> da plataforma, marque <span class="field-label">Enable Zscaler URL-Category blocking on Deny</span>.</li>
        <li>Preencha <span class="field-label">API URL</span> (padrão <code>https://api.zsapi.net</code>), <span class="field-label">ZIdentity Vanity Domain</span>, <span class="field-label">Client ID</span>, <span class="field-label">Client Secret</span> e o nome da <span class="field-label">URL Category</span>.</li>
        <li>Clique em <span class="btn-label">Save Configuration</span> e depois em <span class="btn-label">Test Connection</span> para confirmar que as credenciais funcionam.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/zscaler-card.png" alt="Zscaler Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Zscaler Connection.</strong> Quando habilitado, o botão <strong>Deny</strong> em um aplicativo Shadow SaaS adiciona seu domínio à categoria de URL que você nomear aqui. A categoria já deve existir no Zscaler.</figcaption>
    </figure>
    <div class="callout callout-info">
        <strong>Se o bloqueio estiver desativado,</strong> negar um aplicativo apenas o marca como não autorizado na plataforma; nada é enviado ao Zscaler. Você verá <em>"Marked unsanctioned. Zscaler integration is not enabled; domain was not blocked."</em>
    </div>
</div>


<div class="doc-section" id="breach-alerts">
    <h2>Alertas de Violação / Cibernéticos</h2>
    <p>A página <strong>Violações / Alertas Cibernéticos</strong> reúne em um só lugar os sinais de violações e de inteligência de ameaças da sua cadeia de fornecedores. Abra-a em <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Violações / Alertas Cibernéticos</span> &rarr; <span class="menu-label">Alertas de Violação</span>; um selo vermelho mostra o número de alertas novos. Administradores, usuários do Cyber TPRM e auditores podem vê-la.</p>

    <h3>De onde vêm os alertas</h3>
    <p>Os alertas incluem violações descobertas pelos scanners de Violação &amp; OSINT de IA (veja <a href="#admin-ai">Integração de IA</a>) e, quando habilitado, incidentes de segurança do <a href="#shadow-saas-grip">Grip</a>. Cada alerta mostra a entidade afetada, os usuários potencialmente impactados, a tecnologia e quando foi detectado. Um incidente em um aplicativo SaaS que você <strong>não</strong> integrou como fornecedor é marcado como <strong>&ldquo;Shadow SaaS&rdquo;</strong> com o número de usuários potencialmente impactados; se esse aplicativo for integrado posteriormente, incidentes futuros se anexam ao fornecedor. Abra um alerta para ver os fornecedores afetados, cada um com um link.</p>

    <h3>Quem foi afetado</h3>
    <p>Para um incidente originado do Grip, a contagem de usuários impactados leva a uma lista de <strong>usuários afetados</strong> para aquele aplicativo. A lista é paginada e filtrável (por exemplo, por método de autenticação) e tem uma caixa <strong>Search by name or email</strong> para encontrar uma pessoa específica. Como a lista é armazenada criptografada, a busca é executada sobre os dados descriptografados no aplicativo, portanto funciona da mesma forma que a ordenação e a paginação.</p>

    <h3>Trabalhando os alertas em massa</h3>
    <p>Administradores e usuários Cyber TPRM têm uma barra de ferramentas de seleção múltipla na lista. Marque os alertas que deseja (ou use <strong>Check all</strong>) e aplique uma ação a todos eles de uma vez:</p>
    <ul>
        <li><span class="btn-label">Acknowledge</span> &mdash; marque os alertas como vistos.</li>
        <li><span class="btn-label">False Positive</span> &mdash; marque-os como não sendo um problema real.</li>
        <li><span class="btn-label">Delete</span> &mdash; remova-os. <strong>Somente administradores</strong>, e confirmado antes de executar.</li>
    </ul>
</div>


<!-- ================================================================
     LEGAL: CCPA AND CONTRACTS (CLM)
     ================================================================ -->
<div class="doc-section" id="legal-overview">
    <h2>A seção Jurídico: CCPA e Contratos (CLM)</h2>
    <p>A seção <span class="menu-label">Jurídico</span> da barra lateral contém dois módulos opcionais. Ambos ficam desativados até que um administrador os ative.</p>
    <ol class="steps">
        <li>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>.</li>
        <li>Ative o <strong>Módulo CCPA</strong>, a <strong>Gestão do Ciclo de Vida de Contratos (CLM)</strong> ou ambos e clique em <span class="btn-label">Salvar recursos</span>.</li>
        <li>Atribua às pessoas os grupos certos em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuários</span> com o botão <span class="btn-label">Grupos</span>, por exemplo <strong>Jurídico</strong> ou <strong>Compras</strong>.</li>
    </ol>
    <p>Desativar um módulo oculta suas páginas, modelos e perguntas. Os dados dele são mantidos e voltam quando você o ativa novamente.</p>
    <h3>Onde está cada coisa</h3>
    <table class="doc-table">
        <tr><th>Página</th><th>O que você faz ali</th><th>Quem a vê</th></tr>
        <tr><td><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Contratos (CLM)</span></td><td>A lista de contratos, novos contratos, renovações, aprovações que aguardam você. Tem links para o painel, o playbook, a página de importação e as configurações</td><td>Jurídico, Compras, Cyber TPRM, Administradores *</td></tr>
        <tr><td><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Painel de contratos</span></td><td>Gráficos e uma lista dos contratos que requerem atenção</td><td>As mesmas pessoas</td></tr>
        <tr><td><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Fornecedores CCPA</span></td><td>Fornecedores no escopo da CCPA, o questionário e as lacunas deles</td><td>Jurídico, Cyber TPRM, Administradores</td></tr>
        <tr><td><span class="menu-label">Assinaturas pendentes</span> (topo da barra lateral)</td><td>Contratos que aguardam a sua assinatura</td><td>Signatários autorizados</td></tr>
        <tr><td><span class="menu-label">Configurações de CLM</span> (na página Contratos, ou <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de CLM</span>)</td><td>Política de acesso, regras de aprovação, alertas e as conexões com o Microsoft 365, o DocuSign e o Acrobat Sign</td><td>As pessoas que gerenciam contratos; as conexões são para administradores</td></tr>
    </table>
    <p>* Este é o padrão. A <a href="#legal-clm-access">Política de acesso a contratos</a> pode alterar quem lê e quem gerencia contratos.</p>
    <h3>Um contrato do início ao fim</h3>
    <ol>
        <li>Compras ou o Jurídico <a href="#legal-clm-create">cria o contrato</a> e envia a primeira minuta.</li>
        <li>O Jurídico <a href="#legal-clm-ai">o verifica em relação ao playbook</a> e ao risco do fornecedor, e adiciona as proteções ausentes.</li>
        <li>O Jurídico <a href="#legal-contract-portal">o compartilha com a contraparte</a> e trabalha nas alterações dela.</li>
        <li>Os colegas <a href="#legal-clm-approval-rules">aprovam</a> a versão final após uma <a href="#legal-clm-final-review">revisão final</a>.</li>
        <li>Ele é <a href="#legal-contract-signature">assinado</a> e passa a Assinado.</li>
        <li>Os <a href="#legal-clm-renewals">alertas de renovação</a> lembram você a tempo de renovar, renegociar ou dar o aviso prévio.</li>
    </ol>
</div>

<div class="doc-section" id="legal-ccpa">
    <h2>Fornecedores CCPA</h2>
    <p>O <strong>Módulo CCPA</strong> ajuda você a encontrar e avaliar fornecedores que tratam informações pessoais de residentes da Califórnia nos termos da Lei de Privacidade do Consumidor da Califórnia. Um administrador o ativa em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>.</p>
    <h3>1. O formulário de integração faz as perguntas de escopo</h3>
    <p>As novas solicitações de fornecedor ganham uma seção <strong>Privacidade da Califórnia (CCPA)</strong> com cinco perguntas curtas: se o fornecedor terá acesso a informações pessoais de residentes da Califórnia, se ele faz rastreamento para publicidade ou usa nossos dados para si próprio, se os dados são sensíveis, se o fornecedor nos fornece dados pessoais e se há envolvimento de menores de 16 anos ou de decisões automatizadas. As respostas decidem três coisas:</p>
    <ul>
        <li><strong>Status:</strong> <span class="status-label">No escopo da CCPA</span>, <span class="status-label">Fora do escopo da CCPA</span> ou <span class="status-label">Não avaliado</span>.</li>
        <li><strong>Risco:</strong> Alto risco ou Risco padrão.</li>
        <li><strong>Papel provável:</strong> prestador de serviços ou contratado, terceiro (venda ou compartilhamento) ou fonte ou corretor de dados. O Jurídico confirma o papel.</li>
    </ul>
    <p>Quando um fornecedor se revela no escopo, ele recebe um selo CCPA e o grupo <strong>Jurídico</strong> recebe um e-mail. O resultado é exibido no cartão <strong>Privacidade da Califórnia (CCPA)</strong> na aba <strong>Fornecedor</strong> do fornecedor.</p>
    <h3>2. Trabalhe na lista de Fornecedores CCPA</h3>
    <p>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Fornecedores CCPA</span>. As abas <span class="field-label">No escopo</span>, <span class="field-label">Fora do escopo</span> e <span class="field-label">Não avaliado</span> separam os fornecedores. Cada linha mostra o risco, o papel provável, se o status veio das respostas ou foi definido manualmente, a situação do questionário e as lacunas abertas. Na lista de Integração de Fornecedores, o filtro <span class="field-label">Somente CCPA</span> mostra os mesmos fornecedores.</p>
    <h3>3. Envie o questionário</h3>
    <ol class="steps">
        <li>Abra o fornecedor e vá para a aba <strong>Avaliações</strong> dele.</li>
        <li>Clique em <span class="btn-label">+ Nova Avaliação</span> e escolha <strong>Avaliação de Privacidade de Fornecedores CCPA</strong>.</li>
        <li>Confira o destinatário e crie-a. O fornecedor recebe um link por e-mail.</li>
    </ol>
    <p>O questionário tem 60 perguntas em 10 seções; as perguntas que não se aplicam ao fornecedor ficam ocultas. Ele nunca é enviado automaticamente. O Jurídico, o Cyber TPRM e os administradores podem enviá-lo a qualquer fornecedor.</p>
    <h3>4. Feche as lacunas</h3>
    <p>Cada resposta que não atende ao requisito é listada como uma <strong>Lacuna</strong> com sua referência legal, gravidade e orientação sobre o que pedir. O fornecedor nunca vê essa lista. Para cada lacuna, registre uma decisão com uma observação: Aberta, Em remediação, Risco aceito, Resolvida ou Não se aplica. Administradores e usuários do Cyber TPRM também podem transformar uma lacuna em um acompanhamento no <a href="#tprm-action-plan">Plano de Acao</a> do fornecedor.</p>
    <h3>Definição manual do status</h3>
    <p>Administradores e usuários do Cyber TPRM podem abrir <span class="field-label">Definir o status CCPA manualmente</span> no cartão CCPA, escolher o status e informar um motivo. Um status manual permanece até que você escolha <span class="field-label">Usar respostas de integração</span> novamente. Cada alteração é registrada.</p>
    <div class="callout callout-info">
        <strong>CCPA e contratos:</strong> quando o CLM também está ativado, o contrato de um fornecedor no escopo mostra um <strong>Runbook de CCPA</strong> que insere no contrato os termos exigidos. Consulte <a href="#legal-clm-ai">Playbook, Revisão com IA e Runbooks</a>.
    </div>
    <div class="callout callout-warning">
        <strong>Não é aconselhamento jurídico:</strong> o resultado do escopo e a lista de lacunas ajudam o seu advogado a trabalhar mais rápido. Eles não substituem uma decisão jurídica.
    </div>
</div>

<div class="doc-section" id="legal-contracts">
    <h2>Contratos (CLM): status, versões e comentários</h2>
    <p>A <strong>Gestão do Ciclo de Vida de Contratos</strong> mantém em um só lugar cada contrato, cada uma de suas versões e tudo o que aconteceu com ele. Um administrador a ativa em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>; abra-a em <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Contratos (CLM)</span>. A <a href="#legal-clm-access">Política de acesso a contratos</a> decide quem lê e quem gerencia contratos.</p>

    <h3>Status e quem pode editar</h3>
    <p>Um contrato passa por <strong>Recebimento, Elaboração, Revisão jurídica, Negociação, Aprovação, Pronto para assinatura, Assinado</strong> (ou <strong>Vencido</strong> / <strong>Rescindido</strong>). Compras abre as solicitações e pode editá-las em Recebimento e Elaboração, depois as envia para Revisão jurídica. Da Revisão jurídica até a Aprovação, Compras só pode visualizar um contrato, a menos que um usuário do Jurídico conceda a uma pessoa específica direitos de edição sobre ele no cartão <span class="field-label">Acesso de edição para compras</span>. <strong>Pronto para assinatura</strong> bloqueia uma única versão final (sem alterações controladas, comentários nem texto oculto restantes): nada novo pode ser enviado até que o Jurídico faça o contrato voltar. Quando compras envia um contrato para a revisão jurídica, o responsável jurídico (ou o grupo jurídico) recebe um e-mail.</p>

    <h3>Versões, comparação e revisão de cada arquivo</h3>
    <ul>
        <li><strong>Envie</strong> arquivos Word (.docx) ou PDF, do seu lado ou da contraparte. Cada arquivo é mantido exatamente como foi enviado, com sua impressão digital SHA-256, e verificado em busca de malware.</li>
        <li>Cada versão é revisada automaticamente: alterações controladas, comentários, texto oculto, conteúdo de risco como macros ou links externos, e <strong>alterações feitas sem controlar alterações</strong> em comparação com a versão em que se baseou.</li>
        <li><strong>Compare</strong> quaisquer duas versões e baixe um redline do Word com alterações controladas reais, ou uma cópia em PDF. A formatação do Word é mantida.</li>
        <li><strong>Restaure</strong> uma versão anterior: ela é adicionada novamente como uma nova versão, então nada se perde.</li>
    </ul>

    <h3>Trabalhando com as alterações da contraparte</h3>
    <ol class="steps">
        <li>No cartão <span class="field-label">Comentários</span>, use <span class="btn-label">Baixar a vN para a contraparte</span>, ou envie o link seguro descrito abaixo. Os comentários internos ficam de fora, e o arquivo leva uma referência oculta à versão que você enviou. N é o número da versão (por exemplo, v7); você recebe uma cópia em Word que pode ser enviada ao fornecedor com segurança.</li>
        <li>Quando a cópia deles voltar, envie-a e deixe <span class="field-label">Baseada em</span> no automático. Ela é associada à versão que você enviou, mesmo que você tenha criado versões mais novas desde então.</li>
        <li>No cartão <span class="field-label">Aprovar ou contestar</span>, aceite ou rejeite cada alteração controlada, marque <span class="field-label">Restabelecer nossa redação</span> para alterações feitas sem controlar alterações, ou aceite ou rejeite todo o restante. Suas decisões são salvas como uma nova versão; o arquivo deles é mantido como recebido.</li>
    </ol>

    <h3>Comentários e notas</h3>
    <p>Os comentários do Word em uma versão são marcados como <strong>internos</strong> ou <strong>compartilhados</strong>. Somente os comentários compartilhados vão para a cópia da contraparte. Você também pode adicionar um comentário ao documento, ou uma nota interna que nunca é gravada em nenhum arquivo. Num arquivo da outra parte, todos os comentários começam como internos. Os de pessoas que não são usuários aqui são listados com um botão que compartilha todos os comentários dessa pessoa; compartilhe os da própria outra parte para que a conversa continue no arquivo.</p>

    <h3>Revisão com IA e perguntas (opcional)</h3>
    <p>O Jurídico pode verificar uma versão em relação ao seu próprio playbook, fazer perguntas sobre ela e mandar redigir alterações. Consulte <a href="#legal-clm-ai">Playbook, Revisão com IA e Runbooks</a>.</p>

    <h3>Log de atividades</h3>
    <p>Cada envio, download, mudança de status, decisão e ação no portal é registrado em um log à prova de adulteração: cada entrada é encadeada à anterior, e a página mostra se a cadeia está intacta.</p>
</div>

<div class="doc-section" id="legal-clm-create">
    <h2>Como criar um contrato e encontrá-lo novamente</h2>
    <h3>Novo contrato</h3>
    <ol class="steps">
        <li>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Contratos (CLM)</span> e clique em <strong>Novo contrato</strong>.</li>
        <li>Informe um <span class="field-label">Título</span> e escolha o <span class="field-label">Tipo de contrato</span>: Contrato-quadro de serviços (MSA), Contrato de Serviços Profissionais (PSA), Declaração de trabalho (SOW), Formulário de pedido, Acordo de tratamento de dados (DPA), Acordo de confidencialidade (NDA), Acordo de associado comercial (BAA), Aditivo, Renovação, Contrato de licença, Carta complementar ou Outro.</li>
        <li>Digite na caixa <span class="field-label">Fornecedor</span> para encontrar o fornecedor por empresa, domínio, ou nome ou e-mail de contato, e <strong>escolha-o na lista</strong>. Texto apenas digitado não vincula nenhum fornecedor. O vínculo é o que traz para o contrato o risco, o seguro e o status CCPA do fornecedor.</li>
        <li>Adicione a <span class="field-label">Contraparte (pessoa jurídica)</span>, o valor, a moeda e as datas que você souber. O Jurídico pode definir o <span class="field-label">Responsável jurídico</span>; um <span class="field-label">Responsável de compras/suprimentos</span> também pode ser definido.</li>
        <li>Crie-o. O contrato começa em <span class="status-label">Recebimento</span>. Envie a primeira minuta em Word ou PDF na página dele.</li>
    </ol>
    <h3>A lista de contratos</h3>
    <ul>
        <li><strong>Abas:</strong> <span class="field-label">Abertos</span>, <span class="field-label">Renovações</span>, <span class="field-label">Em revisão jurídica</span>, <span class="field-label">Prontos para assinatura</span>, <span class="field-label">Encerrados</span> e <span class="field-label">Todos</span>. A caixa de busca pesquisa em todas elas, e <span class="btn-label">Exportar CSV</span> baixa a lista que você vê.</li>
        <li><strong>Aguardando você:</strong> as aprovações que pediram a você, as tarefas deixadas por um colega e as solicitações de exclusão são exibidas acima da lista.</li>
    </ul>
    <h3>Painel de contratos</h3>
    <p><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Painel de contratos</span> mostra os contratos abertos, o valor em vigor, o que aguarda assinatura, o que se renova ou vence nos próximos 90 dias, quanto tempo cada etapa leva e quais termos do playbook os fornecedores mais contestam. Clique em uma barra para abrir os contratos por trás dela. <span class="field-label">Requer atenção</span> lista os que têm um prazo e nenhuma decisão, um aviso ausente ou atrasado, uma lacuna de seguro ou nenhuma movimentação há mais de 30 dias.</p>
    <h3>Contratos para Compras</h3>
    <p><span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Compras</span> &rarr; <span class="menu-label">Contratos</span> é uma página diferente: ela lista os documentos contratuais arquivados nos fornecedores. Um contrato do CLM assinado é arquivado ali automaticamente, e a data de vencimento dele segue o contrato, de modo que o Jurídico e Compras sempre trabalham com uma única data.</p>
</div>

<div class="doc-section" id="legal-clm-ai">
    <h2>Playbook, Revisão com IA, Risco de fornecedores e Runbooks</h2>
    <h3>O playbook</h3>
    <p>O playbook é a lista de cláusulas do Jurídico, com a sua posição sobre cada uma: a redação preferida, uma alternativa aceitável e o limite inegociável. Abra-o com <span class="menu-label">Playbook</span> na página Contratos. Uma cláusula pode trazer a redação padrão, aplicar-se somente a alguns tipos de contrato e ser obrigatória quando o fornecedor tem um determinado risco, por exemplo quando trata informações pessoais. A plataforma vem com um playbook padrão que o Jurídico pode alterar.</p>
    <h3>Revisão com IA</h3>
    <p>Um administrador ativa <span class="field-label">Revisão de contratos com IA</span> em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>, com uma plataforma de IA configurada em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integração de IA</span>. O texto do contrato é então enviado a essa plataforma.</p>
    <ul>
        <li><strong>Revisar uma versão:</strong> cada cláusula do playbook recebe um resultado (Atende à nossa posição, Alternativa aceitável, Pior que nossa alternativa ou Ausente) com a citação em que se baseia. As alterações desde a última versão são explicadas em linguagem simples. Uma janela mostra cada etapa e cláusula durante a revisão.</li>
        <li><strong>Perguntar sobre este contrato:</strong> digite uma pergunta como "O fornecedor pode alterar os preços sem o nosso consentimento?". A resposta vem somente do contrato, com citações.</li>
        <li><strong>Redigir as alterações:</strong> a IA transforma uma sugestão em alterações exatas. Você as confere, e as que você mantiver tornam-se alterações controladas em uma nova versão. Quando várias cláusulas têm rascunhos, <strong>Alterações redigidas prontas para aplicar</strong> aplica juntos os marcados, em uma única versão. Uma cláusula que o contrato ainda não tem entra em parágrafo próprio. Um rascunho que já não pode ser aplicado, porque o seu texto mudou, continua na lista: redija-o novamente ou retire-o.</li>
    </ul>
    <p>Cada citação é conferida com o documento, o texto oculto nunca é enviado, e um texto no contrato que tente dar instruções à IA não é seguido, mas sim informado a você. A Revisão com IA não é aconselhamento jurídico e pode deixar passar ou interpretar mal algum termo.</p><p>As alterações controladas feitas pelo seu lado são marcadas como nossas. Você pode mantê-las, retirá-las ou reescrevê-las.</p>
    <h3>Risco de fornecedores e "Adicionar ao documento"</h3>
    <p>O cartão <span class="field-label">Risco de fornecedores</span> mostra o que os seus próprios registros dizem sobre o fornecedor (respostas de integração, classificação de segurança, alertas de violação, revisão de privacidade) e quais proteções isso exige. <span class="btn-label">Adicionar ao documento</span> insere uma proteção ausente na versão do Word mais recente como uma alteração controlada. A contraparte nunca vê este cartão. Para adicionar várias cláusulas de uma vez, use <strong>Várias cláusulas de uma vez</strong> no mesmo cartão: marque as cláusulas, escolha a redação uma única vez e pressione o botão. A redação da revisão por IA é preparada primeiro como rascunho, para que você possa conferi-la antes de incluí-la. Uma cláusula que não pode ser colocada é indicada pelo nome e não impede as outras.</p><p>Para o jurídico, Cyber TPRM e administradores, o cartão mostra também a última análise FAIR concluída do fornecedor: a perda esperada por ano (para preço e condições), o custo de um incidente grave (o pior caso, para o limite de responsabilidade) e um limite recomendado de seguro cibernético. Ele avisa quando o contrato ou o certificado do fornecedor tem menos. Não compartilhe estes valores com o fornecedor.</p>
    <h3>Runbooks</h3>
    <p>Um runbook é uma lista de verificação que aparece na página do contrato quando se aplica. Cada um pode adicionar as cláusulas ausentes como alterações controladas e mostra o que falta fazer antes da assinatura.</p>
    <table class="doc-table">
        <tr><th>Runbook</th><th>Exibido quando</th><th>O que verifica</th></tr>
        <tr><td><strong>CCPA</strong></td><td>O fornecedor está no escopo da CCPA</td><td>O papel do fornecedor, os termos que a CCPA exige para esse papel, o questionário e as lacunas abertas dele</td></tr>
        <tr><td><strong>Criptografia resistente a computação quântica</strong></td><td>O fornecedor trata dados sensíveis</td><td>A cláusula de criptografia pós-quântica e se o servidor do fornecedor aceita uma troca de chaves resistente a computação quântica</td></tr>
        <tr><td><strong>Preços na renovação automática</strong></td><td>O contrato é renovado automaticamente</td><td>Se o preço permanece o mesmo, a menos que ambas as partes assinem um aditivo, e se há um prazo de aviso prévio registrado</td></tr>
    </table>
</div>

<div class="doc-section" id="legal-clm-word">
    <h2>Edição conjunta no Word para a Web (SharePoint)</h2>
    <p>Os colegas podem editar juntos uma minuta no Word para a Web. A contraparte nunca vê o SharePoint; ela continua usando o link seguro.</p>
    <h3>Quando o Microsoft 365 está conectado</h3>
    <ol class="steps">
        <li>No contrato, abra <span class="field-label">Editar no Word para a Web (SharePoint)</span>, escolha a versão e clique em <span class="btn-label">Editar no Word para a Web</span>. Uma cópia com Controlar Alterações ativado é colocada na sua biblioteca do SharePoint.</li>
        <li>Edite e comente a cópia com os seus colegas. <span class="btn-label">Verificar alterações</span> mostra quem a alterou por último.</li>
        <li>Clique em <span class="btn-label">Trazer de volta como nova versão</span>. Ela se torna uma nova versão interna com as verificações de costume. Os comentários feitos ali permanecem internos até você compartilhá-los.</li>
    </ol>
    <h3>Quando não está conectado</h3>
    <p>Baixe a cópia para o SharePoint no mesmo cartão, coloque-a você mesmo no SharePoint e envie a cópia revisada quando terminar.</p>
    <h3>Conexão do Microsoft 365 (administradores)</h3>
    <p>Abra <span class="menu-label">Configurações de CLM</span> e preencha o cartão <strong>Microsoft 365</strong>: ID do diretório, ID do aplicativo, certificado ou segredo do cliente, e o site e a biblioteca do SharePoint. O cartão lista cada etapa para o seu administrador do Microsoft 365. O aplicativo recebe acesso a um único site (Sites.Selected). Clique em <span class="btn-label">Salvar e testar</span>.</p>
</div>

<div class="doc-section" id="legal-contract-portal">
    <h2>Compartilhando um contrato com a contraparte (link seguro)</h2>
    <p>Em vez de trocar arquivos por e-mail, o Jurídico pode enviar à equipe jurídica da contraparte um <strong>link seguro</strong>. Por ele, ela pode baixar a versão que você escolheu, enviar sua resposta, mandar uma mensagem ou confirmar que concorda.</p>
    <ol class="steps">
        <li>No contrato, abra o cartão <span class="field-label">Compartilhar com a contraparte</span> e <span class="field-label">Enviar um link seguro</span>.</li>
        <li>Informe o e-mail (e o nome) da pessoa, escolha a versão a compartilhar, por quantos dias o link funciona (de 1 a 60, o padrão é 14), se ela pode enviar uma resposta e, opcionalmente, uma mensagem.</li>
        <li>Clique em <span class="btn-label">Criar link</span>. O link é enviado por e-mail à pessoa e mostrado a você para copiar. Enquanto ele funcionar, você pode mostrá-lo novamente com <span class="btn-label">Mostrar link</span>; isso é registrado no registro de atividades.</li>
    </ol>
    <p><strong>O que a contraparte vê:</strong> cada vez que ela abre o link em um navegador novo, enviamos por e-mail um código de 6 dígitos, de modo que um link encaminhado não serve para mais ninguém. Depois de digitar o código, ela pode baixar a versão compartilhada (sem os comentários internos), enviar arquivos Word ou PDF, mandar uma mensagem e marcar uma caixa para confirmar que concorda com a versão compartilhada. Os envios dela se tornam novas versões da contraparte, associadas à versão que você compartilhou, com todas as verificações habituais. Ao criar o link, <strong>No navegador, o destinatário pode</strong> define se ele pode sugerir alterações e comentar, apenas comentar ou nenhum dos dois; você pode mudar isso depois no cartão. No editor dele, toda alteração é controlada, ele não pode aceitar nem rejeitar alterações e vê apenas os comentários compartilhados. Ele pode salvar um rascunho privado que ninguém do seu lado vê; você recebe uma nova versão quando ele clica em Enviar. O Word continua sempre possível. Antes de compartilhar um comentário interno, o cartão Comentários mostra o texto exato e quem poderá vê-lo.</p>
    <p><strong>O que você vê:</strong> o cartão lista cada link com seu estado (Ativo, Expirado, Retirado, Substituído, Bloqueado ou Contrato encerrado) e quantas vezes foi aberto, e mostra as mensagens e concordâncias. O responsável jurídico do contrato (ou, se não houver, o grupo Jurídico) recebe um e-mail sempre que a contraparte envia um arquivo, escreve ou concorda.</p>
    <div class="callout callout-info">
        <strong>Proteções integradas:</strong> os códigos expiram após 10 minutos e são limitados a 5 por hora; 20 códigos errados bloqueiam o link. Enviar um link mais novo para a mesma pessoa substitui o anterior. Você pode retirar um link a qualquer momento. Os envios param quando o contrato fica Pronto para assinatura, e todos os links deixam de funcionar quando o contrato é assinado, vence ou é rescindido.
    </div>
</div>

<div class="doc-section" id="legal-nda">
    <h2>NDAs de autoatendimento <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>Aquisições, Cyber TPRM e Jurídico podem convidar outra empresa para um acordo de confidencialidade (NDA) mútuo antes que ela seja fornecedora. Não é necessário ter registro de fornecedor nem conta. Um administrador ativa o recurso em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span> &rarr; <span class="field-label">NDAs de autoatendimento</span>. A página é aberta em Contratos (CLM) com <span class="btn-label">Acordos NDA</span>.</p>
    <h3>Publicar um modelo (Jurídico)</h3>
    <ol class="steps">
        <li>Atribua a função <strong>Signatários autorizados</strong> à pessoa que assina pela sua empresa.</li>
        <li>Adicione o texto inicial recomendado ou seu próprio arquivo do Word com os campos listados, por exemplo <code>{{their_company}}</code>. Peça que seus advogados revisem o texto.</li>
        <li>Outra pessoa do Jurídico abre o arquivo do Word e o publica. Ninguém pode publicar um modelo que adicionou.</li>
    </ol>
    <p>Um texto publicado nunca muda; em vez disso, adicione uma nova revisão. <strong>Arquivar</strong> impede novos convites e deixa que os abertos sejam concluídos. <strong>Retirar</strong> interrompe imediatamente os abertos, e nada mais é enviado para assinatura com esse texto.</p>
    <h3>Convidar uma empresa</h3>
    <p>Informe o nome e o e-mail de trabalho do contato, escolha a finalidade e crie o convite. Ele é enviado por e-mail, e o link é mostrado uma única vez para ser copiado. O link funciona por 14 dias e somente com o código que enviamos por e-mail ao contato. Você vê seus próprios convites; o Jurídico vê todos.</p>
    <h3>O que a outra empresa faz</h3>
    <p>Ela confirma o código, informa sua razão social e seu endereço, lê o acordo e o aceita. Se o contato assina pela empresa e nada foi alterado, o NDA segue direto para assinatura. Aceitar o texto não é uma assinatura: cada signatário recebe um link e um código separados. Antes de assinar, nosso signatário confirma os dados digitados pela outra empresa.</p>
    <p>Todo o resto passa primeiro pelo Jurídico: uma alteração, que a outra empresa faz no navegador ou no Word, uma pergunta ou outro signatário. O mesmo acontece quando uma regra de aprovação abrange NDAs ou uma revisão final é exigida. Um NDA assinado é um contrato como qualquer outro e pode ser vinculado a um fornecedor mais tarde.</p>
    <h3>Um link reutilizável</h3>
    <p>Um administrador também pode ativar <span class="field-label">Link de NDA reutilizável</span> em Recursos. O Jurídico então cria um link na página NDAs, para um site ou uma assinatura de e-mail. Qualquer empresa pode usá-lo para solicitar um NDA. A página não mostra nenhum acordo nem nomes.</p>
    <p>O visitante informa nome, e-mail de trabalho, empresa e o e-mail de trabalho da pessoa com quem fala na sua empresa, e confirma o código que enviamos por e-mail. A solicitação então aguarda na página NDAs. O Jurídico vê todas as solicitações; a pessoa indicada também a vê, se puder enviar NDAs. Verifique se você conhece a empresa: apenas o endereço de e-mail está confirmado. <span class="btn-label">Enviar o convite</span> inicia um convite normal, e <span class="btn-label">Descartar, não enviar nada</span> encerra a solicitação. Novas solicitações são avisadas por e-mail à pessoa indicada, ou ao Jurídico, no máximo uma vez por hora. O e-mail precisa estar ativado. O número de solicitações por caixa de correio, por endereço de rede e por dia é limitado, e solicitações que ninguém confirmou são excluídas após dois dias; as já tratadas, após 90 dias.</p>
</div>

<div class="doc-section" id="employee-ndas">
    <h2>Acordos de confidencialidade de funcionários <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>O RH pode pedir a um funcionário que leia e assine um acordo de confidencialidade em uma página privada. Um administrador ativa <span class="field-label">Acordos de confidencialidade de funcionários</span> em Admin &rarr; Recursos. Ninguém pode usar até que alguém tenha o grupo <strong>HR</strong> ou <strong>Employment Legal</strong>, atribuídos na conta do usuário como qualquer outro grupo. Administradores e o Jurídico não entram automaticamente.</p>
    <p>O Jurídico Trabalhista adiciona o texto do acordo na página Acordos de confidencialidade de funcionários: um arquivo Word próprio ou o texto inicial recomendado. Ele informa o empregador, os estados em que o texto pode ser usado e o que os funcionários podem fazer: só perguntar, também comentar ou também propor alterações. Uma segunda pessoa do Jurídico Trabalhista o publica. <strong>Peça ao seu advogado trabalhista que revise o texto para cada estado em que o usar.</strong> O texto recomendado é um ponto de partida, não aconselhamento jurídico.</p>
    <ol class="steps">
        <li>O RH envia o convite por e-mail.</li>
        <li>O funcionário confirma quem é com um código por e-mail ou, se o login único estiver configurado, com a conta da empresa. Isso não dá acesso ao restante do FairTPRM.</li>
        <li>O funcionário confere nome, cargo e departamento e escolhe o estado em que trabalha. O login único preenche o que sabe, e nada para se ele não enviar nada. O RH vê o que foi alterado.</li>
        <li>O funcionário lê o acordo, pode baixá-lo e assina digitando seu nome. Os dois lados recebem um PDF selado com um certificado.</li>
    </ol>
    <p>Uma pergunta, um comentário ou uma alteração proposta suspende a assinatura até o Jurídico Trabalhista responder. O RH vê que algo está aberto, não o que foi escrito. Quando o texto muda, o funcionário o lê de novo antes de assinar. Se nenhum texto cobrir o estado, o Jurídico Trabalhista é avisado.</p>
    <p>Os acordos são criptografados e não aparecem em nenhum outro lugar: nem em Contratos, nem na busca, nos relatórios ou na API. Ninguém vê o seu por dentro. Em uma emergência, um administrador pode pedir algumas horas de acesso de leitura com um motivo por escrito. O Jurídico Trabalhista é avisado na hora, e cada NDA aberto é registrado.</p>
</div>

<div class="doc-section" id="legal-clm-final-review">
    <h2>Revisão final antes da assinatura</h2>
    <p>O cartão <span class="field-label">Revisão final</span> é a última verificação da versão mais recente antes de ela sair para concordância ou assinatura. Ele exige que a Revisão com IA esteja ativada. Procura alterações e comentários não resolvidos, marcadores de posição e notas de redação deixados no texto, cláusulas do playbook ausentes ou que pioraram, e valores, datas, definições, referências cruzadas e nomes das partes que não conferem entre si. O jurídico também pode pulá-la: abra <strong>Pular a revisão final e enviar vN para assinatura como está</strong>, informe um motivo e a versão mais recente é bloqueada para assinatura. As alterações controladas são aceitas em uma cópia limpa. As aprovações exigidas continuam necessárias e o motivo fica no histórico.</p>
    <ol class="steps">
        <li>Execute a revisão final na versão mais recente. Pode levar alguns minutos.</li>
        <li>Trabalhe na lista de devolução. Cada item pode ser transformado em alterações controladas com <span class="btn-label">Redigir as alterações</span>.</li>
        <li>Envie ou crie uma nova versão e execute a revisão novamente até o cartão informar que a versão está pronta.</li>
    </ol>
    <p>Em <span class="menu-label">Configurações de CLM</span>, o Jurídico pode exigir uma revisão final aprovada antes de Pronto para assinatura. Ela ainda pode ser dispensada com um motivo por escrito, que vai para o registro de atividades.</p>
    <h3>Editar no navegador</h3>
    <p>Não é preciso ter licença do Word. No cartão Versões, <span class="btn-label">Editar no navegador</span> abre a versão mais recente do Word em um editor na página. Somente as pessoas designadas para o contrato podem usá-lo: seus responsáveis, quem recebeu direito de edição e quem está na lista de acesso, e somente enquanto o contrato puder ser alterado. A outra parte nunca acessa esta página: um link seguro pode dar a ela um editor próprio (veja como compartilhar um contrato com a contraparte). O controle de alterações está sempre ativado e não pode ser desativado. <span class="btn-label">Salvar como nova versão</span> mantém todas as versões anteriores. Durante Recebimento e Elaboração, qualquer membro de compras que possa abrir o contrato também pode usá-lo, assim como um membro de compras a quem se pede a aprovação, até que decida.</p>
    <p>Você pode alterar texto e formatação, adicionar e resolver comentários e ver as alterações da outra parte. Aceite ou rejeite as alterações na página do contrato. Imagens, links, novas tabelas, novas listas e notas de rodapé não são possíveis aqui; use o Word para isso. Se alguém adicionar uma versão enquanto você edita, o salvamento é recusado e nada se perde: escolha File &gt; Create a Copy para guardar seu trabalho. Seus comentários ficam internos até que você os compartilhe.</p>
    <h3>Linha do tempo &amp; Minhas tarefas de CLM</h3>
    <p>Abaixo do título de um contrato, <strong>Linha do tempo</strong> mostra cada etapa com a data e a duração, e quem o contrato aguarda agora: pessoas da sua equipe, a outra parte ou ambos. A foto de perfil é exibida quando a pessoa tem uma. A outra parte nunca vê isso. Acima, <strong>Próximo passo</strong> indica a única coisa a fazer agora, com um link; quando outra pessoa precisa agir antes, informa quem. As abas mostram uma parte do contrato por vez, e <strong>Mostrar tudo</strong> mostra a página inteira. Onde se escolhe uma pessoa, digite parte do nome ou do e-mail e selecione na lista.</p>
    <p><strong>Minhas tarefas de CLM</strong>, na barra lateral, lista o que aguarda você nos contratos: aprovações, assinaturas, respostas a revisar, próximos passos dos contratos sob sua responsabilidade e renovações a decidir em até 30 dias. Funciona sem e-mail. Abra uma tarefa para realizá-la; ela sai da lista quando o trabalho é concluído. Quem gerencia contratos também vê o trabalho sem responsável ativo. O número ao lado de <span class="menu-label">Contratos (CLM)</span> no menu mostra quantos contratos aguardam sua aprovação ou revisão.</p>
</div>

<div class="doc-section" id="legal-clm-approval-rules">
    <h2>Regras e etapas de aprovação <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>As regras de aprovação indicam quem deve aprovar um contrato antes que ele possa ser assinado. Elas são mantidas na página Contratos, em <span class="menu-label">Configurações de CLM</span> &rarr; <span class="menu-label">Regras de aprovação</span>, pelas pessoas que gerenciam contratos. Sem regras, o Jurídico escolhe os aprovadores no cartão <span class="field-label">Aprovações</span> de um contrato, e a aprovação só é necessária depois que tiver sido pedida. O Jurídico também pode perguntar a qualquer pessoa pelo nome, como o responsável de negócio. Quem não tiver uma função de contratos obtém acesso apenas a esse contrato, para o ler no navegador e decidir; não é possível perguntar a auditores. Esse acesso termina quando a tarefa de aprovação é encerrada: a pessoa decide, o pedido é rejeitado ou retirado, ou uma versão mais recente é adicionada. Para manter alguém no contrato, marque <span class="field-label">Manter o acesso concedido depois que a tarefa for encerrada</span> ao pedir ou clique em <span class="btn-label">Manter acesso</span> no cartão de acesso. Quem pediu a aprovação recebe o resultado por e-mail.</p>
    <p>Uma regra diz: contratos de <em>um tipo</em> (ou de qualquer tipo) com valor de <em>pelo menos uma quantia</em> (ou de qualquer quantia) precisam da aprovação de <em>uma pessoa indicada</em>, ou de <em>qualquer membro de um grupo</em>, em <em>uma etapa</em> de 1 a 5.</p>
    <ol class="steps">
        <li>No cartão Regras de aprovação, em Adicionar uma regra, dê um <span class="field-label">Nome</span> à regra e escolha o <span class="field-label">Tipo de contrato</span>, a quantia (<span class="field-label">Valor de pelo menos</span>) e sua <span class="field-label">Moeda</span>, a <span class="field-label">Etapa</span> e quem aprova (<span class="field-label">Aprovação de</span>: uma pessoa ou um grupo). Depois clique em <span class="btn-label">Adicionar regra</span>.</li>
        <li>Quando alguém pede a aprovação de uma versão, o formulário lista as regras que se aplicam e quem pode responder por cada uma. Um aprovador deve ser indicado para cada regra.</li>
        <li>As etapas ocorrem em ordem. Os aprovadores da mesma etapa são consultados juntos. Uma etapa posterior é consultada, e pode decidir, somente quando a etapa anterior está concluída.</li>
        <li>Quando todas as etapas tiverem aprovado, a versão pode ser bloqueada para assinatura.</li>
    </ol>
    <h3>O que as regras garantem</h3>
    <ul>
        <li><strong>Uma regra não pode ser pulada.</strong> Sem um aprovador para cada regra a solicitação é recusada, o solicitante não pode responder por uma regra, e retirar um pacote não dispensa o que uma regra exige.</li>
        <li><strong>Valor desconhecido conta como acima da quantia.</strong> Um contrato sem valor, ou com valor em uma moeda diferente da moeda da regra, é tratado como se precisasse da aprovação.</li>
        <li><strong>A aprovação está vinculada aos termos.</strong> Ela cobre a versão exata e o tipo, o valor e a moeda do contrato. Quando um deles muda, o pacote deixa de contar e a aprovação é pedida novamente. O mesmo acontece quando muda o fornecedor do contrato ou é registado um novo risco para ele.</li>
        <li><strong>Verificadas duas vezes.</strong> As regras são verificadas quando a versão é bloqueada para assinatura e novamente quando ela é enviada para assinatura (assinatura eletrônica integrada, DocuSign ou Acrobat Sign), em relação ao contrato e às regras como estão naquele momento.</li>
        <li><strong>Substitutos mantêm seu lugar.</strong> O substituto de um aprovador que saiu assume a mesma etapa e a mesma regra.</li><li><strong>Uma pessoa diferente por regra, se quiser.</strong> Quem pertence a dois grupos pode responder a duas regras. Ative <span class="field-label">Cada regra precisa de uma pessoa diferente</span> no cartão de regras de aprovação para o impedir.</li>
    </ul>
    <p>Adicionar, desativar e excluir uma regra é gravado no log de auditoria.</p>
</div>

<div class="doc-section" id="legal-contract-signature">
    <h2>Assinatura eletrônica</h2>
    <p>Quando um contrato está <strong>Pronto para assinatura</strong>, o Jurídico pode enviar a versão bloqueada a todas as pessoas que assinam, do nosso lado e da contraparte. Os signatários não precisam de uma conta. A única exceção é um signatário escolhido como Signatário autorizado, que entra na plataforma e confirma com sua senha. Quando a última pessoa assina, o FairTPRM adiciona um certificado de conclusão, sela o PDF e move o contrato para <strong>Assinado</strong>.</p>
    <ol class="steps">
        <li>Mova o contrato para <span class="field-label">Pronto para assinatura</span>. Isso bloqueia a versão a ser assinada (ela não pode ter alterações controladas, comentários nem texto oculto).</li>
        <li>No cartão <span class="field-label">Assinaturas</span>, adicione cada signatário: nome, e-mail e, opcionalmente, cargo, empresa e lado (o nosso ou a contraparte). Para o nosso lado, você pode escolher um <a href="#legal-clm-signing-authorities">Signatário autorizado</a>. Até 10 signatários.</li>
        <li>Escolha se eles assinam <strong>um após o outro</strong>, na ordem listada, ou todos ao mesmo tempo; por quantos dias a solicitação fica aberta (de 1 a 60, padrão 30); e uma mensagem opcional.</li>
        <li>Clique em <span class="btn-label">Enviar para assinatura</span>. Cada signatário cuja vez chegou recebe um e-mail com seu próprio link. Os links também são mostrados a você <strong>uma única vez</strong>, para copiar caso um e-mail não chegue.</li>
    </ol>
    <p><strong>Antes do envio,</strong> o aplicativo compara o PDF a ser assinado com o texto do arquivo do Word. As palavras que só um deles tem, por exemplo de um campo ou rótulo de lista, aparecem acima do botão de envio; verifique-as e marque a caixa para enviar. A maioria dos contratos não mostra nenhuma lista.</p>
    <p><strong>Um lembrete</strong> aparece no cartão Assinaturas quando um seguro exigido por este contrato está ausente, é insuficiente ou venceu, ou quando o texto ainda tem endereços fictícios como name@company.example. Você ainda pode enviar. A revisão final também aponta endereços fictícios. Uma cópia limpa só é bloqueada quando diz exatamente o mesmo que a versão da qual foi feita.</p>
    <h3>O que o signatário faz</h3>
    <ol class="steps">
        <li><strong>Confirma sua identidade:</strong> ao abrir o link, é solicitado um código de 6 dígitos, enviado a ele por e-mail. Um link encaminhado não serve para nada sem acesso à caixa de correio dele.</li>
        <li><strong>Concorda em assinar eletronicamente:</strong> ele lê um breve aviso de consentimento (registros e assinaturas eletrônicos, cópia em papel mediante solicitação, como retirar o consentimento) e marca uma caixa.</li>
        <li><strong>Abre o documento:</strong> o PDF a ser assinado é aberto em uma nova guia. Ele não pode assinar antes de abri-lo.</li>
        <li><strong>Assina:</strong> ele digita seu nome completo (e, opcionalmente, seu cargo) e marca uma caixa confirmando que tem a intenção de assinar este documento, identificado por sua impressão digital. Ele também pode <strong>recusar</strong>, informando um motivo.</li>
    </ol>
    <p>Todos assinam o mesmo PDF. A impressão digital SHA-256 dele é registrada quando a solicitação é enviada e confirmada por cada signatário, de modo que ninguém pode assinar um arquivo diferente.</p>
    <h3>A cópia assinada final</h3>
    <p>Após a última assinatura, o FairTPRM gera um <strong>Certificado de conclusão</strong> que lista cada signatário, o e-mail, quando ele se verificou, consentiu, abriu e assinou, o nome que digitou, o endereço IP e o navegador, e a impressão digital do documento. O certificado é anexado ao final do acordo ou mantido como um documento separado: o padrão é definido em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>, e o Jurídico pode escolher de outra forma em um contrato. O PDF é então selado com uma assinatura digital: qualquer alteração posterior aparece como inválida no painel de assinaturas de um leitor de PDF. Os signatários e o Jurídico recebem por e-mail um link para a cópia assinada, e o Jurídico pode baixá-la, assim como o PDF que foi enviado, pelo cartão Assinaturas.</p><p>Se uma cópia assinada registrada disser que um emissor de certificado não está na lista, o Jurídico pode verificar os certificados novamente após uma atualização.</p>
    <p><strong>Carimbo do tempo confiável opcional:</strong> um administrador pode definir um servidor de carimbo do tempo (RFC 3161) em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>. Assim, cada cópia assinada também leva um carimbo do tempo desse servidor, que comprova quando ela foi assinada de forma independente deste sistema. Se o servidor não puder ser acessado, as assinaturas continuam válidas e o Jurídico pode tentar selar novamente no cartão Assinaturas.</p>
    <h3>Onde as assinaturas ficam no documento</h3>
    <p>As marcações de assinatura já existentes no documento são encontradas e usadas. Para posicionar os campos você mesmo, abra <span class="field-label">Posicionar campos de assinatura</span> em um contrato que esteja Pronto para assinatura e arraste Assinatura, Iniciais, Nome, Cargo, Data da assinatura, Empresa ou E-mail para a página, para cada signatário. O signatário 1 é a linha 1 da lista de signatários. Quem não tiver um campo assina em uma página de assinaturas adicionada depois do documento.</p>
    <h3>Assinado em outro lugar</h3>
    <p>Para um contrato assinado em papel ou em outro serviço, use <span class="field-label">Registrar como assinado em outro lugar</span> no cartão Assinaturas e envie o PDF assinado exatamente como foi entregue. As assinaturas digitais dele são verificadas, o contrato passa a Assinado e a cópia é arquivada no fornecedor.</p>
    <h3>Acompanhamento e alterações</h3>
    <p>O cartão Assinaturas mostra a etapa de cada signatário (convidado, abriu o link, verificado, concordou, abriu o documento, assinou, recusou, bloqueado). O Jurídico recebe um e-mail quando alguém assina, recusa ou bloqueia seu link. O Jurídico pode enviar a um signatário um novo link (o antigo deixa de funcionar e um link bloqueado é desbloqueado) ou retirar toda a solicitação, informando um motivo. Tirar o contrato de Pronto para assinatura retira automaticamente uma solicitação aberta. Uma solicitação recusada, retirada ou expirada pode ser substituída por uma nova.</p>
    <div class="callout callout-info">
        <strong>Proteções integradas:</strong> somente as pessoas que gerenciam contratos podem enviar, reenviar ou retirar. Ou seja, o Jurídico e também os administradores quando a política de acesso é Equipe pequena. Os links são armazenados apenas como impressões digitais. Os códigos expiram após 10 minutos e são limitados a 5 por hora; 20 códigos errados bloqueiam o link. Cada etapa (envio, código solicitado, verificação, consentimento, documento aberto, assinatura, recusa, retirada, conclusão, download) é registrada no log de atividades à prova de adulteração do contrato.
    </div>
    <div class="callout callout-warning">
        <strong>Sobre a validade jurídica:</strong> trata-se de uma assinatura eletrônica simples, conforme reconhecida pelo ESIGN Act e pela UETA nos EUA e pelo eIDAS na UE. Alguns documentos (por exemplo, certos documentos imobiliários, de família ou autenticados em cartório, ou contratos que exigem uma assinatura eletrônica qualificada) não podem ser assinados dessa forma. Em caso de dúvida, consulte seu assessor jurídico.
    </div>
</div>

<div class="doc-section" id="legal-clm-signing-authorities">
    <h2>Signatários autorizados e Assinaturas pendentes</h2>
    <p>Um <strong>Signatário autorizado</strong> assina contratos pela sua empresa dentro do aplicativo, sem links por e-mail. O grupo existe somente enquanto o CLM está ativado.</p>
    <h3>Configuração</h3>
    <ol class="steps">
        <li>Um administrador adiciona a pessoa ao grupo <strong>Signatários autorizados</strong> em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuários</span> com o botão <span class="btn-label">Grupos</span>.</li>
        <li>Quando o Jurídico envia um contrato para assinatura, escolhe a pessoa na lista <span class="field-label">Signatário autorizado</span> de um signatário do nosso lado.</li>
    </ol>
    <h3>Como assinar um contrato</h3>
    <ol class="steps">
        <li>Você recebe um e-mail, e <span class="menu-label">Assinaturas pendentes</span>, no topo da barra lateral, mostra uma contagem. Abra-a.</li>
        <li>Na primeira vez, clique em <span class="btn-label">Configurar a minha assinatura</span>: digite-a, desenhe-a ou envie uma imagem. Ela é armazenada criptografada e inserida em cada contrato que você assina.</li>
        <li>Clique em <span class="btn-label">Rever e assinar</span>, depois abra e leia o documento. Você não pode assinar antes de abri-lo.</li>
        <li>Informe sua senha e o código do autenticador, se usar um, e clique em <span class="btn-label">Assinar o contrato</span>. Você também pode recusar.</li>
    </ol>
    <p>Você vê somente os contratos que foram atribuídos a você. Senhas erradas repetidas bloqueiam a solicitação; o Jurídico pode enviá-la novamente.</p>
    <p><strong>Contratos que você assinou</strong> lista todos os contratos que você assinou no aplicativo. Abra ali a cópia final; até que todos tenham assinado, você recebe o documento que assinou. Cada abertura fica anotada no registro de atividades do contrato.</p>
</div>

<div class="doc-section" id="legal-clm-docusign">
    <h2>Conector do DocuSign <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>A versão bloqueada para assinatura pode ser enviada pela sua própria conta do DocuSign em vez da assinatura eletrônica integrada. O envio usa as mesmas verificações, a mesma versão bloqueada e exatamente o mesmo PDF. Os signatários recebem o e-mail do próprio DocuSign e assinam lá. Quando o envelope é concluído, o FairTPRM baixa o PDF combinado (documentos e certificado de conclusão), guarda-o byte por byte, verifica-o como qualquer cópia assinada, arquiva-o com o fornecedor e move o contrato para <strong>Assinado</strong>.</p>
    <h3>Conectando sua conta do DocuSign</h3>
    <p>Um administrador faz isso uma vez, na página Contratos, em <span class="menu-label">Configurações de CLM</span> &rarr; <span class="menu-label">DocuSign</span>. Você precisa de uma conta DocuSign com acesso à API; uma conta gratuita de desenvolvedor basta para um teste.</p>
    <ol class="steps">
        <li><strong>Crie um aplicativo.</strong> No DocuSign, abra <span class="menu-label">Apps and Keys</span> e adicione um aplicativo. Se o DocuSign perguntar o tipo de integração, escolha o de uma integração usada pela sua própria organização (mostrado como <em>Private custom integration</em>), não um tipo de parceiro ou revendedor. Copie a <strong>chave de integração</strong> do aplicativo.</li>
        <li><strong>Adicione um par de chaves.</strong> No aplicativo, em Service Integration, gere um par de chaves RSA e copie a <strong>chave privada</strong> imediatamente: o DocuSign a mostra uma única vez. Nenhuma chave secreta é necessária.</li>
        <li><strong>Adicione um URI de redirecionamento.</strong> No aplicativo, adicione o endereço da sua página Configurações do CLM (mostrado no cartão DocuSign) como URI de redirecionamento. Ele é usado apenas na etapa de consentimento abaixo.</li>
        <li><strong>Encontre o ID de usuário.</strong> Na página Apps and Keys, copie o <strong>User ID</strong> do usuário do DocuSign em cujo nome os contratos são enviados.</li>
        <li><strong>Informe os valores.</strong> No cartão DocuSign, marque <span class="field-label">Usar o DocuSign para assinaturas</span>, escolha o <span class="field-label">Ambiente</span> (Desenvolvedor (demo) ou Produção), informe a <span class="field-label">Chave de integração</span>, o <span class="field-label">ID de usuário do remetente</span> e a <span class="field-label">Chave privada RSA da chave de integração</span>, e clique em <span class="btn-label">Salvar e testar</span>. A conexão é testada imediatamente.</li>
        <li><strong>Conceda o consentimento uma vez.</strong> O primeiro teste responde que o consentimento é necessário. Clique em <span class="btn-label">Abrir a página de consentimento do DocuSign</span>, entre como esse usuário do DocuSign (ou como um administrador do DocuSign) e aceite. Você volta para Configurações do CLM, que testa a conexão novamente e mostra o resultado.</li>
    </ol>
    <p>A chave privada, a chave do Connect e o token de acesso são armazenados criptografados e nunca mais são mostrados. O servidor precisa conseguir acessar <code>account.docusign.com</code> (produção) ou <code>account-d.docusign.com</code> (desenvolvedor) e <code>*.docusign.net</code> por HTTPS.</p>
    <h3>Opcional: mensagens de status do DocuSign (Connect)</h3>
    <p>Sem isso, uma tarefa agendada (<span class="field-label">CLM DocuSign Status</span>, a cada 15 minutos) lê cada envelope aberto. Com isso, o DocuSign avisa o FairTPRM sobre uma assinatura em segundos. Seu endereço do FairTPRM precisa ser acessível pela internet por HTTPS.</p>
    <ol class="steps">
        <li>No DocuSign, abra as páginas de administração, depois <span class="menu-label">Integrations</span> &rarr; <span class="menu-label">Connect</span> &rarr; <span class="menu-label">Connect Keys</span>, e adicione uma chave secreta. Copie-a imediatamente.</li>
        <li>No cartão DocuSign, informe-a como <span class="field-label">Chave HMAC do Connect</span> e marque <span class="field-label">Receber mensagens de status do DocuSign (Connect)</span>.</li>
    </ol>
    <p>Nenhuma configuração do Connect é necessária no DocuSign: cada envelope leva o endereço a ser notificado. Uma mensagem só é aceita quando sua assinatura HMAC-SHA256 corresponde à chave armazenada, uma mensagem repetida é tratada uma única vez, e nada do que está em uma mensagem é tomado como verdade: ela apenas faz o FairTPRM ler esse envelope no DocuSign.</p>
    <h3>Enviando e acompanhando um envelope</h3>
    <ol class="steps">
        <li>Bloqueie a versão para assinatura e adicione os signatários, como na assinatura eletrônica integrada.</li>
        <li>Em <span class="field-label">Enviar com</span>, escolha <strong>DocuSign</strong> e clique em <span class="btn-label">Enviar para assinatura</span>. Os campos de assinatura vêm dos campos de assinatura marcados no documento; um signatário sem um deles recebe um campo no rodapé da última página. Os signatários assinam em ordem ou todos ao mesmo tempo, e o envelope expira após o número de dias que você escolheu.</li>
        <li>O cartão Assinaturas mostra o status do envelope. O Jurídico pode ler o status sob demanda ou anular o envelope com um motivo. O status pode ser lido novamente após um minuto.</li>
    </ol>
    <ul>
        <li>Nenhum envelope é enviado duas vezes: quando uma resposta do DocuSign se perde, o envelope é procurado antes que algo seja enviado de novo.</li>
        <li>Envelopes recusados, anulados e expirados são encerrados com o motivo e deixam o contrato pronto para ser enviado novamente.</li>
        <li>Enquanto um envelope está em andamento, o contrato não pode ser desbloqueado, enviado novamente nem registrado como assinado em outro lugar. Anule o envelope primeiro.</li>
    </ul>
    <div class="callout callout-warning">
        <strong>Limites desta versão:</strong> um PDF por envelope, sem assinatura incorporada (embedded signing) e sem modelos do DocuSign. A passagem de uma conta de desenvolvedor para produção segue a revisão de go-live do aplicativo feita pelo próprio DocuSign.
    </div>
    <p>DocuSign é uma marca comercial da Docusign, Inc. O FairTPRM não é afiliado à Docusign, Inc. nem endossado por ela.</p>
</div>

<div class="doc-section" id="legal-clm-acrobat-sign">
    <h2>Conector do Adobe Acrobat Sign <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>A versão bloqueada também pode ser enviada pela sua própria conta do Acrobat Sign. Funciona como o conector do DocuSign: as mesmas verificações, o mesmo PDF, e a cópia assinada com o respectivo relatório de auditoria volta para o contrato, que passa a <strong>Assinado</strong>. Somente o remetente precisa de uma licença do Acrobat Sign.</p>
    <h3>Conexão da sua conta (administradores)</h3>
    <ol class="steps">
        <li>No Acrobat Sign, abra os aplicativos de API da sua conta e crie um aplicativo para a sua própria conta (domínio: Customer).</li>
        <li>No cartão <span class="field-label">Adobe Acrobat Sign</span> em <span class="menu-label">Configurações de CLM</span>, copie o endereço de redirecionamento e informe-o nas configurações OAuth do aplicativo. Ative os escopos que o cartão lista, cada um com o modificador "self".</li>
        <li>Informe o <span class="field-label">ID do aplicativo (client ID)</span> e o <span class="field-label">Segredo do cliente</span> no cartão, marque <span class="field-label">Usar o Acrobat Sign para assinaturas de contratos</span> e salve.</li>
        <li>Clique em <span class="btn-label">Conectar ao Acrobat Sign</span>, entre como o usuário em cujo nome os contratos são enviados e autorize o aplicativo.</li>
    </ol>
    <div class="callout callout-info">
        <strong>A página de login informa uma solicitação inválida?</strong> Sua conta pode estar em um endereço próprio. Copie o endereço exibido no navegador quando você está conectado ao Acrobat Sign, por exemplo <code>secure.na4.adobesign.com</code>, para <span class="field-label">Endereço de login da conta (opcional)</span>, salve e conecte novamente.
    </div>
    <h3>Envio e acompanhamento de um acordo</h3>
    <ol class="steps">
        <li>Bloqueie a versão para assinatura, adicione os signatários e escolha <strong>Acrobat Sign</strong> em <span class="field-label">Enviar com</span>.</li>
        <li>Os signatários recebem o e-mail do próprio Acrobat Sign e assinam lá. A tarefa <span class="field-label">CLM Acrobat Sign Status</span> lê o status a cada 15 minutos, ou em até um minuto quando você ativa as mensagens de status (webhook) no cartão.</li>
        <li>Um acordo recusado, cancelado ou expirado é encerrado e deixa o contrato pronto para ser enviado novamente. O Jurídico pode cancelar um acordo com um motivo.</li>
    </ol>
    <p>Adobe e Acrobat Sign são marcas comerciais da Adobe. O FairTPRM não é afiliado à Adobe, nem endossado ou patrocinado por ela.</p>
</div>

<div class="doc-section" id="legal-clm-execution-evidence">
    <h2>Evidência de assinatura e correções <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>O cartão <span class="field-label">Evidência de assinatura</span> de um contrato mostra como o contrato foi assinado e quão bem isso está comprovado: selado pela assinatura eletrônica integrada, uma cópia assinada cuja assinatura foi verificada, uma cópia aceita com um motivo por escrito, ou nenhuma cópia registrada. O Jurídico pode corrigir o registro posteriormente. O arquivo armazenado nunca é alterado, e cada ação é gravada no log de atividades e no log de auditoria com os valores antigos e novos.</p>
    <h3>Registrar a cópia assinada mais tarde</h3>
    <p>Um contrato assinado ou vencido sem cópia assinada registrada (assinado antes de a evidência ser guardada, ou marcado como assinado com um motivo) pode receber o PDF quando ele for encontrado. O arquivo passa pela mesma verificação de assinatura de qualquer cópia assinada em outro lugar, torna-se a evidência em vigor e é arquivado com o fornecedor. O status e as datas do contrato não mudam.</p>
    <h3>Corrigir os dados</h3>
    <p>A data de assinatura, os signatários e a referência digitados com uma cópia assinada em outro lugar podem ser corrigidos, com um motivo.</p>
    <h3>Rescindir um registro errado</h3>
    <p>Quando o próprio registro está errado (arquivo errado, contrato errado, uma assinatura sem poderes):</p>
    <ol class="steps">
        <li>Um usuário do Jurídico solicita a rescisão e informa o motivo.</li>
        <li>Um <strong>segundo</strong> usuário do Jurídico a confirma. A pessoa que solicitou não pode confirmar a própria solicitação; a solicitação também pode ser abandonada.</li>
        <li>Um contrato assinado volta para <strong>Negociação</strong>, desbloqueado. Um contrato vencido ou rescindido mantém seu status.</li>
    </ol>
    <p>O arquivo permanece registrado, marcado como não sendo mais a cópia assinada final, e o cartão continua mostrando quem o rescindiu e por quê. Uma cópia correta pode ser registrada depois.</p>
    <div class="callout callout-info">
        <strong>Sobre as verificações de assinatura:</strong> em um PDF assinado, verifica-se se a assinatura digital está intacta e se houve alterações feitas após a assinatura. Os dados de validação que um serviço de assinatura adiciona depois de sua assinatura (certificados e respostas de revogação, como em um PDF do DocuSign) não são uma alteração. Uma assinatura intacta, mas emitida por uma autoridade certificadora que este servidor não conhece, é mostrada como válida, mas não confiável.
    </div>
</div>

<div class="doc-section" id="legal-clm-renewals">
    <h2>Renovações, avisos e cartas de notificação</h2>
    <p>O cartão <span class="field-label">Renovação e aviso prévio</span> de um contrato calcula o último dia para dar o aviso prévio a partir da data de vencimento e do período de aviso prévio.</p>
    <table class="doc-table">
        <tr><th>Tipo de renovação</th><th>O que acontece na data final</th></tr>
        <tr><td><strong>Prazo fixo</strong></td><td>O contrato vence</td></tr>
        <tr><td><strong>Renova automaticamente</strong></td><td>O contrato passa para o próximo período, a menos que um aviso para encerrá-lo tenha sido enviado a tempo</td></tr>
        <tr><td><strong>Evergreen</strong></td><td>Não há data final; vigora até que alguém dê o aviso prévio</td></tr>
    </table>
    <h3>Decidindo a tempo</h3>
    <ol class="steps">
        <li>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Contratos (CLM)</span> e escolha a aba <span class="field-label">Renovações</span>. Ela lista os contratos assinados com um prazo nos próximos 120 dias, os mais próximos primeiro.</li>
        <li>Abra o contrato e registre a decisão: <span class="field-label">Renovar</span>, <span class="field-label">Renegociar</span> ou <span class="field-label">Rescindir</span>. Somente o Jurídico pode registrar Rescindir.</li>
        <li>Se o contrato precisar terminar, envie o aviso e certifique-se de que ele esteja registrado, conforme descrito abaixo.</li>
    </ol>
    <p>Os responsáveis e o solicitante recebem um e-mail 120, 90, 60, 30, 14, 7 e 1 dia antes de um prazo de aviso prévio ou de um vencimento. Os dias, e os grupos que também são avisados, são definidos em <span class="menu-label">Configurações de CLM</span> &rarr; <span class="menu-label">Alertas de renovação</span>. A tarefa diária <strong>CLM Renewals</strong> envia os alertas e passa os contratos para o próximo período.</p>
    <div class="callout callout-warning">
        <strong>Rescindir, por si só, não encerra um contrato com renovação automática.</strong> Ele só termina quando há registro de um aviso enviado dentro do prazo. Sem esse registro, o contrato é mantido como Assinado e os responsáveis são avisados, para que o Jurídico possa resolver a questão.
    </div>
    <h3>Cartas de notificação</h3>
    <p>Em um contrato assinado, o Jurídico pode clicar em <span class="btn-label">Redigir uma carta de notificação</span> para uma não renovação, uma rescisão ou uma renegociação, editar o texto e depois escolher como ela será enviada:</p>
    <ul>
        <li><strong>Enviar por e-mail pelo aplicativo.</strong> A carta é enviada como PDF, e o aviso é registrado com o PDF como comprovante.</li>
        <li><strong>Enviar você mesmo,</strong> depois registrar para quem foi, quando e como.</li>
        <li><strong>Entregar para Compras.</strong> Compras a envia da própria caixa de e-mail e a registra.</li>
    </ul>
    <h3>Avisos enviados</h3>
    <p>A lista <span class="field-label">Avisos enviados</span> guarda cada aviso com a data, o método, o destinatário e o comprovante, e informa se foi feito dentro do prazo. Um registro incorreto é anulado com um motivo, nunca excluído.</p>
</div>

<div class="doc-section" id="legal-clm-insurance">
    <h2>Certificados de seguro (COI)</h2>
    <p>O cartão <span class="field-label">Seguros</span> de um contrato compara a cobertura que o contrato exige com o certificado de seguro do fornecedor. Um certificado de seguro arquivado manualmente na aba Documentos do fornecedor aparece no Cyber To-Do e nos lembretes de certificados; seus limites não são comparados com o contrato.</p>
    <ol class="steps">
        <li>No cartão, abra <span class="field-label">Seguros exigidos por este contrato</span> e informe o limite mínimo para responsabilidade civil cibernética, geral, profissional (E&amp;O) e umbrella. Deixe em branco o que não for exigido.</li>
        <li>Clique em <span class="btn-label">Pedir ao fornecedor um certificado de seguro</span>. O fornecedor recebe um formulário curto, envia o certificado e informa os limites e as datas dele.</li>
        <li>O certificado é arquivado nos documentos do fornecedor. O cartão mostra o que está atendido, ausente, baixo demais ou vencido. Quando a plataforma de IA está ativada, ela também lê o certificado; quando os dois divergem, vale o limite menor.</li>
    </ol>
    <p>O certificado em vigor hoje é o que vale. Um que comece depois é exibido como também arquivado. A tarefa <strong>COI Expiry Reminders</strong> pede ao fornecedor um novo certificado 30 dias antes do término do antigo e envia e-mail às pessoas definidas em <span class="menu-label">Configurações de CLM</span>.</p>
</div>

<div class="doc-section" id="legal-clm-terms">
    <h2>Condições vigentes e acordos relacionados <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>Um acordo principal, um pedido e um aditivo podem, cada um, dizer algo diferente sobre o mesmo assunto, por exemplo com que rapidez um incidente deve ser comunicado. O cartão <span class="field-label">Condições vigentes</span> responde qual deles rege este contrato em um dia que você escolher e cita o trecho.</p>
    <ol class="steps">
        <li><strong>Registrar uma condição.</strong> O Jurídico escolhe a condição (aviso de incidente, aviso de violação, exclusão de dados, período de aviso prévio, condições de pagamento, limite de responsabilidade, seguro cibernético, disponibilidade, direitos de auditoria ou lei aplicável), informa o valor, a seção e o trecho citado.</li>
        <li><strong>Confirmá-la.</strong> Uma condição só vale depois que um usuário do Jurídico a confirma, e somente quando o acordo está assinado.</li>
        <li><strong>Registrar como os acordos se relacionam.</strong> Indique que este acordo altera, substitui, incorpora, renova ou se aplica a outro. Uma condição só substitui outra quando essa relação o diz; caso contrário, o cartão mostra um conflito em vez de adivinhar.</li>
    </ol>
    <p>O vínculo simples com o acordo principal (<span class="field-label">Parte de (acordo principal)</span>), em Renovação e aviso prévio, serve para navegação, por exemplo de um pedido para o respectivo acordo principal.</p>
</div>

<div class="doc-section" id="legal-clm-obligations">
    <h2>Obrigações depois da assinatura <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>Um contrato assinado pede que as pessoas façam coisas: enviar um relatório de auditoria todo ano, avisar-nos de um incidente em até 48 horas, excluir dados no fim. O cartão Obrigações, na aba Condições de um contrato assinado, registra quem precisa fazer o quê e até quando, com o trecho de origem. O Jurídico adiciona uma obrigação manualmente ou deixa a IA ler a versão mais recente e propor o que encontra. Nada conta até que o Jurídico tenha verificado, escolhido um responsável e confirmado.</p>
    <ul>
        <li><strong>Em uma data</strong> ou <strong>repetidamente</strong> (a cada tantos meses). Uma série que começa no dia 31 usa o último dia dos meses mais curtos.</li>
        <li><strong>Depois de um evento</strong>, por exemplo 48 horas após um incidente. O Jurídico registra o evento com uma referência e a hora em que soubemos dele. Se ninguém souber a hora ainda, a obrigação pede essa informação e não mostra vencimento. O prazo também pode vir das condições vigentes; assim, um aditivo muda sozinho o vencimento do trabalho aberto.</li>
        <li>As horas são horas reais, também quando muda o horário oficial. Os dias úteis deixam de fora os fins de semana e os feriados listados em Contratos &rarr; Configurações.</li>
    </ul>
    <p>O responsável encontra a obrigação em <strong>Minhas tarefas de CLM</strong> e a informa como feita, com um documento como comprovante quando for pedido. Ele não precisa de acesso ao contrato: vê apenas o título, a data e o nome do contrato. Em um contrato restrito, só pode ser indicado alguém que possa abri-lo. Quando a conta do responsável não está mais ativa, o suplente assume; sem suplente, o Jurídico é avisado.</p>
    <p>Alguém do Jurídico que não enviou o comprovante o aceita ou recusa. O trabalho feito no prazo continua no prazo, mesmo que seja verificado depois. O Jurídico pode dispensar uma data até certo dia, com um motivo; depois desse dia, ela fica aberta de novo. Uma alteração encerra a regra antiga e inicia uma nova: o que está feito ou vencido fica como está. Quando o contrato termina, só continuam as obrigações marcadas como ainda devidas.</p>
    <p><strong>Jurídico &rarr; Obrigações</strong> lista as obrigações de todos os contratos que você pode abrir, com exportação em CSV. Uma tarefa executada a cada hora envia cada lembrete uma só vez: antes do vencimento, quando está vencida e quando um comprovante aguarda verificação. A API fornece as datas em <code>GET /contracts/{id}/obligations</code>.</p>
</div>

<div class="doc-section" id="legal-clm-credits">
    <h2>Créditos de serviço por interrupções <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>Alguns contratos prometem que um serviço fique disponível durante certa parte de cada mês e devolvem dinheiro quando isso não acontece. O cartão Créditos de serviço, na aba Condições de um contrato assinado, registra essa promessa: a disponibilidade, as faixas de crédito, o preço, os limites, os dias para solicitar e o trecho de origem. O Jurídico a adiciona e confirma. As novas condições valem a partir do mês que você informar; os meses fechados mantêm as condições com que foram fechados.</p>
    <ul>
        <li><strong>Registrar as interrupções.</strong> O responsável pelo serviço informa cada interrupção com início, fim e uma referência, ou importa um arquivo CSV. Interrupções que se sobrepõem são contadas uma só vez, e a mesma referência conta uma só vez. O tempo que o contrato deixa de fora, como manutenção anunciada, é registrado como "não conta", com um motivo.</li>
        <li><strong>Fechar o mês.</strong> Quando um mês termina, o responsável declara que o registro está completo e o fecha. Só então a disponibilidade e o crédito são calculados. Um mês que ninguém conseguiu medir é fechado como "não medido"; ele nunca conta como 100 por cento.</li>
        <li><strong>Solicitar e contabilizar.</strong> O Jurídico ou Compras registra a solicitação, a resposta e o que foi recebido, cada item com uma referência. Um valor só conta como recebido depois de contabilizado, e ninguém pode contabilizar mais do que é devido. Um lançamento nunca é alterado: um recebimento estornado e uma correção são lançamentos próprios.</li>
    </ul>
    <p>O responsável não precisa de acesso ao contrato: ele vê o serviço, a meta e as interrupções, mas nenhum valor e nenhum trecho. Um mês fechado pode ser reaberto com um motivo, desde que nada tenha sido solicitado ou contabilizado. Os meses são fechados e o dinheiro é contabilizado somente em seu próprio nome, não enquanto você estiver conectado como outra pessoa.</p>
    <p>Quando o contrato dá um direito adicional depois de vários meses descumpridos, o Jurídico recebe uma tarefa para analisar isso. O produto não encerra nenhum contrato nem envia nenhuma solicitação sozinho, e nenhuma pontuação ou número de risco muda.</p>
    <p><strong>Jurídico &rarr; Créditos de serviço</strong> lista o que ainda é devido, o que foi solicitado e o que foi recebido em cada moeda para todos os contratos que você pode abrir, com exportação em CSV. Uma tarefa executada a cada hora envia cada lembrete uma só vez: um mês a fechar, um crédito a solicitar e os últimos sete dias para solicitá-lo. A API fornece os números em <code>GET /contracts/{id}/service-credits</code>.</p>
</div>

<div class="doc-section" id="legal-clm-library">
    <h2>Modelos e cláusulas aprovadas <span class="new-badge">Novo em 3.1.0</span></h2>
    <p><strong>Jurídico &rarr; Modelos e cláusulas</strong> reúne os textos aprovados pelo departamento jurídico: modelos de contratos inteiros e cláusulas avulsas. Uma pessoa do departamento adiciona um texto como rascunho, e outra lê e publica. Um texto publicado nunca muda. Uma nova revisão toma o seu lugar, e a página mostra quais contratos usaram cada revisão.</p>
    <ul>
        <li><strong>Adicionar um modelo.</strong> Envie um arquivo do Word limpo para um tipo de contrato e escreva um campo como <code>{{name}}</code> onde algo precisa ser preenchido. Os nomes das duas empresas, o título, as datas e o valor vêm dos dados do contrato. Os outros campos são perguntados, com um rótulo que o departamento jurídico pode mudar enquanto o texto for um rascunho.</li>
        <li><strong>Começar um contrato com um modelo.</strong> Em um contrato em recebimento ou redação que ainda não tem versão, escolha "Começar com um modelo" no cartão Versões, preencha os campos e leia o texto pronto. Só o texto que você leu é salvo, como versão 1.</li>
        <li><strong>Adicionar uma cláusula aprovada.</strong> Quando o contrato já tem uma versão em Word, "Adicionar uma cláusula aprovada" insere a cláusula palavra por palavra, como alteração controlada em uma nova versão. Informe o número do parágrafo depois do qual ela entra ou deixe o campo vazio para colocá-la antes das assinaturas.</li>
    </ul>
    <p>Quem pode adicionar uma versão a um contrato pode usar os textos publicados para esse tipo. O texto pode ser alterado depois como qualquer outro, por isso cada contrato continua a passar pelas revisões e aprovações normais. O registro de atividades informa o texto e a sua revisão.</p>
    <p>O departamento jurídico pode colocar um texto fora de uso, para que ninguém mais o escolha, ou retirá-lo com um motivo quando ele não deveria ter sido usado. Os contratos que o contêm ficam como estão: abra a lista de contratos abaixo do texto e verifique-os.</p>
</div>

<div class="doc-section" id="legal-clm-term-search">
    <h2>Pesquisar contratos por condição <span class="new-badge">Novo em 3.1.0</span></h2>
    <p><strong>Jurídico &rarr; Pesquisar por condição</strong> responde a perguntas sobre todos os contratos assinados de uma vez, como quem deve nos avisar de um incidente de segurança em até 48 horas. Escolha uma condição, depois um critério como "no máximo 48" e quem deve fazer. A pesquisa usa as condições que o Jurídico registrou e confirmou na página do contrato. Ela não lê os documentos nem pesquisa obrigações.</p>
    <ul>
        <li><strong>Correspondências.</strong> A condição que rege o contrato hoje atende à pesquisa. Um pedido sem condição própria segue o seu contrato principal, e um aditivo substitui o que altera, exatamente como no cartão de condições vigentes.</li>
        <li><strong>Para verificar manualmente.</strong> O registro não resolve a questão: declarações diferentes sem nada que indique qual prevalece, um contrato restrito que você não pode abrir, um valor em outra moeda ou ninguém indicado como responsável.</li>
        <li><strong>Sem condição confirmada.</strong> Não há nada confirmado no registro. Leia esta lista como trabalho a fazer, não como um "não".</li>
    </ul>
    <p>A pesquisa abrange os contratos em vigor. Marque a caixa para incluir os encerrados. Você só vê contratos que pode abrir. "CSV" exporta a lista exibida, com o trecho citado e onde ele está, e a exportação é gravada no log de auditoria.</p>
</div>

<div class="doc-section" id="legal-clm-access">
    <h2>Política de acesso a contratos <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>Uma única política decide quem pode ler, revisar e gerenciar contratos. Cada página, lista, download de arquivo, número do painel, e-mail e chamada de API consulta a mesma política, de modo que uma pessoa nunca vê em um lugar o que lhe é negado em outro. Defina-a na página Contratos, em <span class="menu-label">Configurações de CLM</span> &rarr; <span class="menu-label">Política de acesso</span>.</p>
    <table class="doc-table">
        <tr><th>Opção</th><th>Quem pode fazer o quê</th></tr>
        <tr><td><strong>Small team</strong> (padrão)</td><td>Administradores e Jurídico gerenciam os contratos. Cyber TPRM lê e comenta. Compras trabalha no recebimento e na elaboração e lê o restante.</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>As funções são separadas. Somente o Jurídico gerencia os contratos. Cyber TPRM lê e comenta. Compras trabalha no recebimento e na elaboração. Auditores leem. Uma conta de administrador não tem, por si só, acesso a contratos. Uma versão só pode ser bloqueada para assinatura depois que um pacote de aprovação foi aprovado.</td></tr>
    </table>
    <p>Antes de você alterar a opção, a página mostra o que a alteração significa para cada pessoa. <strong>Restringir</strong> a política vale imediatamente. <strong>Afrouxá-la</strong> fica apenas proposto: passa a valer quando uma segunda pessoa do grupo Jurídico confirma. A revisão da política em vigor é gravada no log de atividades cada vez que uma versão é bloqueada para assinatura.</p>
    <h3>Contratos restritos</h3>
    <p>Um contrato pode ser restrito ao seu responsável jurídico e a uma lista de acesso nominal, com um motivo. Para todas as outras pessoas, o contrato é omitido em todos os lugares: listas, contagens, a visão de renovações, acordos vinculados, o painel, sugestões de nomes, e-mails de renovação e de seguro, downloads de arquivos e a API (um token de API nunca alcança um contrato restrito). Abrir o endereço dele mostra um aviso que não cita nada.</p>
    <ul>
        <li>Aprovadores, delegados e a pessoa a quem uma carta de notificação é entregue são adicionados automaticamente à lista de acesso.</li>
        <li>A última pessoa que gerencia o contrato não pode ser removida da lista.</li>
        <li>Uma pessoa sem um papel de contratos pode ser adicionada para ler apenas um contrato.</li>
        <li>Um contrato assinado e restrito deixa uma linha na aba <strong>Documentos</strong> do fornecedor com seu tipo e suas datas: sem nome e sem arquivo. Assim, os colegas sabem que ele existe e podem pedir para lê-lo.</li>
    </ul>
    <h3>Acesso temporário de leitura</h3>
    <p>Há duas maneiras de permitir que uma pessoa leia um contrato até uma data, no máximo 30 dias à frente:</p>
    <ul>
        <li><strong>A pedido:</strong> na aba <strong>Documentos</strong> do fornecedor, uma pessoa clica na linha de um contrato restrito e escreve por que precisa dele. O responsável jurídico e a lista de acesso recebem um e-mail, e concedem ou recusam o acesso no cartão <span class="field-label">Acesso</span> do contrato.</li>
        <li><strong>Concedido:</strong> o Jurídico, Compras ou um administrador abre o cartão <span class="field-label">Acesso</span> de um contrato que ele próprio pode ler, escolhe a pessoa, a data final e um motivo e clica em <span class="btn-label">Conceder acesso de leitura</span>.</li>
    </ul>
    <p>A pessoa pode ler e baixar, e não pode alterar nada. O acesso não pode ser repassado. Ele termina sozinho, ou antes com <span class="btn-label">Encerrar agora</span>.</p>
    <h3>Acesso excepcional</h3>
    <p>Somente um superadministrador pode abrir um contrato que não tem permissão para ver, e somente informando um motivo por escrito. Isso não funciona enquanto um administrador atua como outro usuário. O acesso:</p>
    <ul>
        <li>termina sozinho após um número definido de horas (4 por padrão; de 1 a 24, definido no cartão Política de acesso);</li>
        <li>é gravado no registro de atividades do contrato e no log de auditoria;</li>
        <li>é comunicado por e-mail ao responsável jurídico e à lista de acesso;</li>
        <li>permanece em uma lista de revisão até que uma segunda pessoa o tenha revisado;</li>
        <li>dá somente direitos de leitura, para alguém cujo papel não gerencia contratos.</li>
    </ul>
    <div class="callout callout-info">
        <strong>É bom saber:</strong> o painel mantém os números em cache separados para cada público, de modo que uma contagem nunca revela que existe um contrato restrito.
    </div>
</div>

<div class="doc-section" id="legal-clm-account-changes">
    <h2>Atribuições de contratos quando uma conta muda <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>Quando uma conta é desativada ou excluída (por SCIM, por um administrador ou por uma ação agendada), ou perde o papel que uma atribuição exige, o FairTPRM cuida das atribuições de contratos dessa pessoa. Uma verificação diária detecta alterações feitas em qualquer outro lugar. <strong>Nada é reatribuído automaticamente:</strong> uma pessoa do Jurídico decide quem assume.</p>
    <table class="doc-table">
        <tr><th>A pessoa era</th><th>O que acontece</th></tr>
        <tr><td>Um aprovador com uma aprovação pendente</td><td>A aprovação é liberada. O pacote de aprovação continua aberto e o contrato não pode ser bloqueado para assinatura até que o Jurídico indique um substituto ou retire o pacote. As decisões já tomadas permanecem registradas, e o substituto as vê.</td></tr>
        <tr><td>O responsável jurídico ou o responsável de compras de um contrato aberto</td><td>O contrato vai para uma fila na lista de contratos. O Jurídico indica o sucessor na página do contrato.</td></tr>
        <tr><td>Um signatário que ainda deve uma assinatura no aplicativo</td><td>A assinatura vai para a mesma fila. Um signatário nunca é substituído pelo sistema.</td></tr>
        <tr><td>Titular de direitos de edição, de uma entrada em lista de acesso, de uma carta de notificação ou de uma alteração de política proposta</td><td>Esses itens são retirados.</td></tr>
    </table>
    <p>Um provedor de identidade muitas vezes informa a mesma alteração mais de uma vez: um aviso repetido não cria uma segunda tarefa. Ativar a conta novamente não restaura nada; as atribuições são feitas de novo por uma pessoa. Cada etapa é gravada no log de atividades do contrato e no log de auditoria, e as pessoas que gerenciam contratos recebem um e-mail por alteração.</p>
</div>

<div class="doc-section" id="legal-clm-import">
    <h2>Importação de contratos assinados <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>Traga de uma só vez para o CLM os contratos assinados em outro lugar. As pessoas que gerenciam contratos podem importar.</p>
    <ol class="steps">
        <li>Na página Contratos, clique em <span class="menu-label">Importar contratos assinados</span> e depois em <span class="btn-label">Baixar o modelo (ZIP)</span>. Ele contém um exemplo de <code>contracts.csv</code>, um README que explica cada coluna e dois PDFs de amostra.</li>
        <li>Preencha o <code>contracts.csv</code>, adicione seus arquivos PDF e envie o ZIP. Você também pode enviar somente o CSV quando a coluna de arquivo dele contiver links https.</li>
        <li>Clique em <span class="btn-label">Verificar o arquivo</span>. A prévia mostra cada linha com o fornecedor ao qual foi associada, a verificação da assinatura digital e o que precisa ser corrigido. Nada foi criado ainda. Quando a plataforma de IA está ativada, <span class="btn-label">Auto Attribution</span> pode propor fornecedores para as linhas sem correspondência.</li>
        <li>Marque a confirmação e importe as linhas prontas. Isso é executado em segundo plano.</li>
        <li>Os contratos importados chegam como <strong>Inativo</strong>: somente você e os administradores os veem. Confira-os e depois ative os que deseja manter. Até lá, você pode excluí-los imediatamente.</li>
    </ol>
    <p>Cada contrato precisa de uma data de início e uma data de fim; só um contrato evergreen não tem data de fim. As datas podem ser escritas de várias formas, como 2027-01-31, 1/31/2027 ou Jan 31, 2027. Para datas como 3/4/2027, escolha no envio se o mês ou o dia vem primeiro. Nada mais é presumido: quando faltam a moeda, o tipo de renovação, o status, o acesso ou a data da assinatura, a prévia pergunta a você, e a linha espera a sua resposta.</p>
    <p>Importar o mesmo arquivo novamente ignora todos os contratos que já estão lá.</p>
</div>

<div class="doc-section" id="legal-clm-delete">
    <h2>Exclusão de um contrato <span class="new-badge">Novo em 3.1.0</span></h2>
    <p>A exclusão remove um contrato com seus arquivos, versões, comentários e histórico, e não pode ser desfeita. Por isso, um contrato ativo exige duas pessoas:</p>
    <ul>
        <li>Quando o Jurídico pede, um administrador decide.</li>
        <li>Quando um administrador pede, o responsável jurídico do contrato ou alguém do Jurídico decide.</li>
        <li>Um superadministrador pode excluir um contrato sozinho, com um motivo.</li>
    </ul>
    <p>A solicitação exige um motivo e se encerra após 14 dias sem uma decisão. A segunda pessoa pode recusá-la com uma observação, e quem fez o pedido pode retirá-lo. Um contrato com outros contratos subordinados a ele não pode ser excluído até que eles sejam movidos ou removidos. Um registro permanente da exclusão é mantido, e a cópia assinada permanece nos documentos do fornecedor.</p>
    <p><strong>Retenção legal:</strong> na página do contrato, quem gerencia contratos pode aplicar uma retenção informando o assunto e um motivo. Enquanto um contrato está retido, ninguém pode excluí-lo, nem suas cópias assinadas nos documentos do fornecedor, nem o fornecedor, nem mesmo um superadministrador. Outra pessoa, do Jurídico ou um administrador, libera a retenção com um motivo. Quem liberou uma retenção não pode ser quem exclui o contrato. Um contrato retido por vários assuntos continua protegido até que todas as retenções sejam liberadas. Se um contrato retido se tornar restrito, a cópia sai dos documentos do fornecedor como de costume; a cópia assinada permanece com o contrato. O fornecedor de um contrato retido não pode ser alterado.</p>
</div>

<div class="doc-section" id="legal-clm-settings">
    <h2>Visão rápida das Configurações de CLM</h2>
    <p>Abra <span class="menu-label">Módulo TPRM</span> &rarr; <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Contratos (CLM)</span> &rarr; <span class="menu-label">Configurações de CLM</span>, ou <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de CLM</span>. A chave do próprio módulo, a Revisão com IA, o certificado e o servidor de carimbo do tempo ficam em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>.</p>
    <table class="doc-table">
        <tr><th>Cartão</th><th>O que controla</th></tr>
        <tr><td><strong>Política de acesso</strong></td><td>Quem lê, revisa e gerencia contratos. Consulte <a href="#legal-clm-access">Política de acesso a contratos</a></td></tr>
        <tr><td><strong>Regras de aprovação</strong></td><td>Quem deve aprovar, por tipo e valor do contrato. Consulte <a href="#legal-clm-approval-rules">Regras e etapas de aprovação</a></td></tr>
        <tr><td><strong>Alertas de renovação</strong></td><td>Quando os alertas são enviados, quem mais é avisado e o período de renovação padrão</td></tr>
        <tr><td><strong>E-mails do certificado de seguro</strong></td><td>Quem recebe e-mail quando o certificado de um fornecedor está prestes a vencer</td></tr>
        <tr><td><strong>Revisão final</strong></td><td>Se uma revisão final aprovada é necessária antes de Pronto para assinatura</td></tr>
        <tr><td><strong>Microsoft 365</strong></td><td>A conexão para o Word para a Web. Consulte <a href="#legal-clm-word">Edição conjunta no Word para a Web</a></td></tr>
        <tr><td><strong>DocuSign</strong></td><td>Consulte <a href="#legal-clm-docusign">Conector do DocuSign</a></td></tr>
        <tr><td><strong>Adobe Acrobat Sign</strong></td><td>Consulte <a href="#legal-clm-acrobat-sign">Conector do Adobe Acrobat Sign</a></td></tr>
    </table>
</div>


<!-- ================================================================
     ADMIN PORTAL
     ================================================================ -->
<div class="doc-section" id="admin-pages">
    <h2>Como se orientar no Portal Admin</h2>
    <p>Clique em <span class="menu-label">Administração</span> na barra lateral ou em <span class="btn-label">Admin</span> na barra superior. A página abre em <span class="menu-label">Todas as definições</span>, onde cada página de configurações é agrupada por área. A linha no topo de cada página (Definições &rsaquo; Área &rsaquo; Página) mostra onde você está. Neste guia, <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de e-mail</span> significa: abra Administração e depois Configurações de e-mail.</p>
    <table class="doc-table">
        <tr><th>Área</th><th>Páginas</th></tr>
        <tr><td><strong>Plataforma</strong></td><td><strong>Geral</strong> (nome, identidade visual, idiomas, fuso horário, limites de login), <strong>Recursos</strong> (chaves de CCPA e CLM), <strong>Configurações de e-mail</strong>, <strong>Agendador</strong> (tarefas automatizadas), <strong>Bloqueio</strong> (firewall web e limites de taxa), <strong>Backup do banco de dados</strong> *, <strong>Atualizações de SQL</strong>, <strong>Registro de atividades</strong>, <strong>Versão</strong></td></tr>
        <tr><td><strong>Identidade e acesso</strong></td><td><strong>Usuários</strong>, <strong>Grupos ACL</strong>, <strong>Usuários desligados</strong>, <strong>SSO SAML</strong> *, <strong>API RESTful</strong> (tokens de API e documentação), <strong>Tokens de incorporação</strong></td></tr>
        <tr><td><strong>Risco de fornecedores</strong></td><td><strong>Regras de fluxo de trabalho</strong>, <strong>Construtor de modelos</strong>, <strong>Referência de campos</strong>, <strong>Pontuação de risco</strong>, <strong>Padrões FAIR</strong> (custos de violação e tetos de perda)</td></tr>
        <tr><td><strong>Monitoramento e integrações</strong></td><td><strong>SRS</strong> (fontes de classificação), <strong>Shadow SaaS</strong> (Grip, Hero, Zscaler), <strong>Integração de IA</strong>, <strong>open-ctem</strong></td></tr>
        <tr><td><strong>Jurídico</strong></td><td><strong>Configurações de CLM</strong></td></tr>
    </table>
    <p>* Somente superadministradores. Usuários do Cyber TPRM que não são administradores podem abrir Regras de fluxo de trabalho, Construtor de modelos e Referência de campos.</p>
</div>

<div class="doc-section" id="admin-general">
    <h2>Portal Admin: Configurações Gerais</h2>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Geral</span> contém o nome da empresa, o endereço da plataforma, o tempo limite da sessão, o número de logins malsucedidos antes de uma conta ser bloqueada, por quanto tempo o registro de atividades é mantido, o fuso horário, os <a href="#language">idiomas</a> e a <a href="#admin-branding">identidade visual</a>. Clique em <span class="btn-label">Salvar configuração</span> para aplicar. O tempo limite da sessão (5 minutos a 24 horas), os logins malsucedidos (1 a 50) e o tempo de bloqueio (1 minuto a 24 horas) valem conforme salvos.</p><p>Em <span class="menu-label">Usuários</span>, uma conta bloqueada por falhas de login mostra até quando está bloqueada. Você pode desbloqueá-la na hora; uma nova senha também encerra o bloqueio. Somente um superadministrador pode desbloquear a conta de um administrador.</p><p>Em <span class="menu-label">Lockdown</span>, bloqueio de scanners, limite de taxa e endereços confiáveis são configurações separadas, e a página mostra o que as regras ativas do firewall aplicam. Os modelos de e-mail podem ser salvos com o firewall ligado.</p><p>Em <span class="menu-label">Scheduler</span>, a tarefa <strong>Certificate Expiry Reminders</strong> fica desativada até você ativá-la. Abaixo da lista você escolhe quem recebe o e-mail: todos os usuários ativos do Cyber TPRM, uma lista de endereços ou ambos.</p><p>A tarefa <strong>Public Registries</strong> do Scheduler fica desativada até você ativá-la. Ela baixa uma vez por dia a lista pública do FedRAMP Marketplace; nenhum dado de fornecedor é enviado. A aba <span class="menu-label">Documentos</span> do fornecedor sugere então entradas correspondentes. Somente Cyber TPRM e administradores as confirmam ou rejeitam. Uma listagem não altera nenhuma pontuação nem é um certificado em arquivo.</p>
</div>

<div class="doc-section" id="admin-branding">
    <h2>Identidade Visual &amp; Tema</h2>
    <p>Personalize a aparência da plataforma: envie os logotipos do cabeçalho e do rodapé e o favicon, e defina as cores do cabeçalho, do rodapé, dos botões e da navegação, além da largura desta. Role até a parte de identidade visual em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Geral</span>. Cada usuário ainda pode escolher claro ou escuro para si, consulte <a href="#dashboard-modules">Seu Perfil</a>.</p>
</div>

<div class="doc-section" id="admin-super-admin">
    <h2>Nível de Conta Super-Administrador</h2>
    <p>O FairTPRM tem dois níveis de contas de administrador: <strong>Superadministradores</strong> e <strong>Administradores</strong>.</p>
    <table class="doc-table">
        <tr><th>Nível</th><th>Como reconhecê-lo</th></tr>
        <tr><td><strong>Superadministrador</strong></td><td>A conta tem a marcação <span class="field-label">Superadministrador</span>, exibida em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuários</span></td></tr>
        <tr><td><strong>Administrador</strong></td><td>A conta é de administrador ou está no grupo integrado Administrador, sem a marcação Superadministrador</td></tr>
    </table>
    <h3>O que somente um superadministrador pode fazer</h3>
    <ul>
        <li>Criar, editar, desativar ou remover contas de administrador e adicionar pessoas ao grupo Administrador</li>
        <li>Criar e alterar grupos ACL</li>
        <li>Abrir <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Backup do banco de dados</span> e <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO SAML</span></li>
        <li>Obter acesso excepcional a um contrato restrito ou excluir um contrato sozinho</li>
    </ul>
    <p>Isso impede que um administrador comum crie mais administradores ou amplie os próprios direitos.</p>
    <div class="callout callout-warning">
        <strong>Recuperação:</strong> a primeira conta criada durante a instalação é de superadministrador. Mantenha pelo menos duas contas desse tipo. Se o logon único falhar, o <a href="#admin-saml">login local de emergência</a> permite que você volte a entrar.
    </div>
</div>

<div class="doc-section" id="admin-users">
    <h2>Gestão de Usuários</h2>
    <p>Gerencie contas de usuário e atribuições de grupo. Navegue até <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span>.</p>

    <h3>Atribuindo Usuários a Grupos ACL</h3>
    <ol class="steps">
        <li>Navegue até <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span>.</li>
        <li>Encontre o usuário na lista.</li>
        <li>Clique no botão <span class="btn-label">Groups</span> ao lado do nome do usuário.</li>
        <li>Um modal aparecerá mostrando todos os grupos disponíveis com caixas de seleção. Marque os grupos que deseja atribuir (ex.: <strong>Cyber GRC</strong>, <strong>Administrator</strong>).</li>
        <li>Clique em <span class="btn-label">Guardar Atribuições</span>.</li>
    </ol>
    <p>Além de atribuir os grupos fornecidos, os superadministradores podem criar seus próprios grupos com um conjunto de permissões personalizado, consulte <a href="#admin-acl-groups">Grupos ACL e controle de acesso personalizado</a>.</p>

    <h3>Quando alguém sai: Usuários desligados</h3>
    <p>Desativar uma conta apenas impede que a pessoa faça login. Removê-la (aqui ou pelo seu provedor de identidade via SCIM) encerra todo o acesso definitivamente, mas o nome permanece em tudo o que a pessoa fez. Aquilo pelo que ela era responsável, como fornecedores, tarefas e controles, fica sem atribuição:</p>
    <ol class="steps">
        <li>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Usuários desligados</span> e clique em <span class="btn-label">Abrir</span> ao lado da pessoa.</li>
        <li>Selecione alguns ou todos os registros, escolha uma pessoa que possa assumi-los e clique em <span class="btn-label">Reatribuir selecionados</span>. Registros de que ninguém precisa podem ser encerrados com uma observação.</li>
        <li>As atribuições de contratos vão para o Jurídico, consulte <a href="#legal-clm-account-changes">Atribuições de contratos quando uma conta muda</a>.</li>
    </ol>
</div>

<div class="doc-section" id="admin-acl-groups">
    <h2>Grupos ACL &amp; Controle de Acesso Personalizado</h2>
    <p>A plataforma vem com grupos integrados: Administrador, Cyber TPRM, Compras, Parte Interessada, Auditor, Cyber GRC, GRC Contributors, Jurídico, Gerenciamento de postura (usado com o Grip) e Signatários autorizados (usado com o CLM). <strong>Superadministradores</strong> também podem criar seus próprios grupos e ajustar exatamente o que cada um pode fazer. Abra <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Grupos ACL</span>. Qualquer administrador pode ver esta página; somente os superadministradores veem os controles de criação, edição e permissões.</p>

    <h3>Os grupos fornecidos são protegidos</h3>
    <p>Os grupos integrados são marcados como <strong>Sistema</strong>. Eles não podem ser excluídos nem renomeados, e suas permissões são somente leitura: você pode abrir <span class="btn-label">Ver Permissões</span> para ver exatamente o que concedem, mas não alterá-las. Isso mantém estáveis os padrões dos quais todos dependem.</p>

    <h3>Criando um grupo personalizado</h3>
    <ol class="steps">
        <li>Clique em <span class="btn-label">+ Create Group</span>.</li>
        <li>Insira um <span class="field-label">Group Name (machine)</span> (letras minúsculas, números, sublinhados &mdash; isto é fixo depois de criado), um <span class="field-label">Display Name</span> amigável e uma <span class="field-label">Description</span>.</li>
        <li>Opcionalmente, use <span class="field-label">Copiar permissões de</span> para <strong>clonar</strong> um grupo existente (inclusive um grupo Sistema) como ponto de partida e depois ajuste-o. Deixe em <em>Começar sem permissões</em> para construir a partir do zero.</li>
        <li>Clique em <span class="btn-label">Create Group</span>.</li>
    </ol>

    <h3>Ajustando a matriz de permissões</h3>
    <p>Abra as <span class="btn-label">Permissions</span> de um grupo personalizado. As permissões são agrupadas por módulo (Vendor Onboarding, FAIR Analysis, Assessments, Security Rating (SRS), Annual Reviews, GRC, Posture Management (Grip) e Api). Cada permissão é marcada como <strong>Read</strong> ou <strong>Read/Write</strong>, e cada módulo tem três predefinições de um clique:</p>
    <ul>
        <li><span class="btn-label">Read</span> &mdash; concede apenas as permissões de visualizar/listar/exportar daquele módulo.</li>
        <li><span class="btn-label">Read &amp; Write</span> &mdash; concede tudo (visualizar <em>e</em> alterar).</li>
        <li><span class="btn-label">None</span> &mdash; limpa o módulo.</li>
    </ul>
    <p>Clique em <span class="btn-label">Save Permissions</span> quando terminar. Conceder <strong>Read</strong> nunca implica acesso de escrita &mdash; a capacidade de alterar algo é sempre uma concessão separada e explícita. Todas as alterações de grupo são registradas em auditoria.</p>
</div>

<div class="doc-section" id="admin-templates">
    <h2>Construtor de Modelos de Avaliação</h2>
    <p>O <strong>Construtor de modelos</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Construtor de modelos</span>) é onde os administradores e os usuários do Cyber TPRM criam os questionários de avaliação e de integração. Use <span class="btn-label">+ Adicionar Seção</span> e <span class="btn-label">+ Adicionar Pergunta</span> para montar um modelo.</p>

    <h3>Quem pode enviar um modelo e regras de lacunas</h3>
    <p><span class="field-label">Quem pode enviar esta avaliação</span> limita um modelo aos grupos escolhidos; os administradores e o Cyber TPRM sempre podem enviá-lo. O questionário CCPA usa isso para permitir que o Jurídico o envie a qualquer fornecedor. Uma pergunta também pode ter uma regra de lacuna: quando a resposta não é a que está em conformidade, os revisores a veem como uma lacuna com uma gravidade e uma orientação. Os respondentes nunca veem as regras de lacunas.</p>

    <h3>Tipos de pergunta e mapeamento de campo</h3>
    <p>O <span class="field-label">Question Type</span> de uma pergunta agora inclui <strong>Phone</strong>, <strong>VAT Number</strong>, <strong>Checkboxes</strong> e <strong>Button Group (Multi)</strong> além dos familiares tipos de texto, menu suspenso e rádio (veja <a href="#custom-onboarding">Campos de Integração Personalizados</a> para o que cada um captura). O <span class="field-label">Field Name</span> de uma pergunta mapeia sua resposta para um campo de fornecedor; escolha um campo integrado ou um personalizado que você registrou em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span>.</p>

    <h3>Certificate Upload Instructions</h3>
    <p>Em um modelo, você pode preencher <span class="field-label">Certificate Upload Instructions</span> &mdash; o texto exibido a um fornecedor no prompt <em>&ldquo;Do you have a Certificate?&rdquo;</em>. Isso permite que um modelo convide qualquer certificado (SOC 2 Type 2, ISO 27001 e assim por diante), não apenas ISO 27001. Se você deixar em branco, uma mensagem genérica é exibida.</p>

    <h3>Visibilidade por função em modelos de integração</h3>
    <p>Para modelos de <strong>integração</strong>, seções e perguntas personalizadas carregam controles <span class="field-label">Visible to Roles</span> e <span class="field-label">Visible and Editable Roles</span>, para que você decida quem pode ver e editar cada campo personalizado. Veja <a href="#custom-onboarding">Campos de Integração Personalizados &amp; a Aba Custom Data</a>.</p>

    <h3>Modelos desativados ficam ocultos por padrão</h3>
    <p>A lista de modelos mostra apenas modelos <strong>ativos</strong>. Se algum tiver sido desativado, um botão <span class="btn-label">Show Deactivated (N)</span> os revela (e alterna de volta para <span class="btn-label">Hide Deactivated (N)</span>), mantendo a lista de um locatário de longa duração focada nos modelos realmente em uso sem perder o acesso aos aposentados.</p>
</div>

<div class="doc-section" id="admin-risk-scoring">
    <h2>Configuração de Pontuação de Risco e Maturidade</h2>
    <p>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Pontuação de risco</span> para personalizar como os riscos são exibidos e pontuados no Registro de Riscos, no seu mapa de calor e em todos os formulários de risco. As alterações têm efeito imediato; não é necessário reiniciar.</p>

    <h3>Bandas de risco</h3>
    <p>A plataforma usa quatro bandas de risco: <strong>Critical</strong>, <strong>High</strong>, <strong>Medium</strong> e <strong>Low</strong>. Para cada banda você pode alterar três coisas:</p>
    <ul>
        <li><strong>Rótulo de exibição</strong> -- O nome exibido nos selos, relatórios e no registro de riscos (ex.: mude "Critical" para "Very High" para corresponder ao seu ISMS).</li>
        <li><strong>Limiar de pontuação</strong> -- A pontuação mínima (1&ndash;25) que um risco deve atingir para cair nesta banda. Os limiares devem permanecer em ordem: Critical &gt; High &gt; Medium. A plataforma aplica isso automaticamente.</li>
        <li><strong>Cor</strong> -- Use o seletor de cor ou digite um código hex diretamente. Um selo de prévia ao vivo é atualizado enquanto você digita para que você possa ver o resultado antes de salvar.</li>
    </ul>
    <p>Clique em <span class="btn-label">Salvar Configurações</span> para aplicar. Clique em <span class="btn-label">Restaurar padrões</span> para restaurar todos os valores originais.</p>

    <div class="callout callout-info">
        <strong>Limiares padrão:</strong> Critical &ge;20, High &ge;12, Medium &ge;6, Low &lt;6. A fórmula de pontuação subjacente (Probabilidade &times; Impacto, 1&ndash;25) não muda.
    </div>

    <h3>Nomes dos níveis de probabilidade e consequência</h3>
    <p>O registro de riscos usa uma matriz 5&times;5. Você pode renomear todos os cinco níveis de probabilidade (padrão: Rare / Unlikely / Possible / Likely / Almost Certain) e todos os cinco níveis de consequência (padrão: Insignificant / Minor / Moderate / Major / Catastrophic) para corresponder à terminologia aprovada pela sua organização. Estes são apenas rótulos de exibição -- os valores numéricos subjacentes e a fórmula de pontuação permanecem inalterados.</p>

    <h3>Nomes das categorias de risco</h3>
    <p>Os sete rótulos de categoria de risco (Strategic, Operational, Financial, Compliance, Reputational, Technology, Third Party) também podem ser renomeados para corresponder ao idioma interno da sua organização.</p>

    <h3>Modelos de maturidade configuráveis (SSE-CMM / CMMI)</h3>
    <p>Role para baixo na página Pontuação de risco até chegar à seção <strong>Modelo de maturidade</strong>. Por padrão, a plataforma usa uma escala de maturidade integrada de 4 níveis (Inicial / Em desenvolvimento / Definido / Gerenciado). Este recurso permite mudar para uma escala de 5 níveis ou renomear os níveis para corresponder ao CMMI ou ao SSE-CMM, sem alterar mais nada.</p>

    <h4>Habilitando o modelo personalizado</h4>
    <ol class="steps">
        <li>Marque <span class="field-label">Enable custom maturity model</span>. Os campos de configuração aparecem abaixo do botão de alternância.</li>
        <li>Em <span class="field-label">Number of Maturity Levels</span>, escolha <strong>4 níveis</strong> (padrão) ou <strong>5 níveis</strong> (CMMI / SSE-CMM).</li>
        <li>Digite seu próprio rótulo em cada campo de nível. Você também pode clicar em um dos botões de preset:
            <ul>
                <li><span class="btn-label">Apply SSE-CMM (5 levels)</span> -- preenche Performed Informally / Planned and Tracked / Well Defined / Quantitatively Controlled / Continuously Improving.</li>
                <li><span class="btn-label">Reset to Default (4 levels)</span> -- preenche os rótulos originais Initial / Developing / Defined / Managed.</li>
            </ul>
        </li>
        <li>Clique em <span class="btn-label">Save Maturity Settings</span>.</li>
    </ol>

    <h4>Onde a escala configurada aparece</h4>
    <p>Uma vez salva, a escala configurada é refletida em todos os lugares onde a maturidade é exibida:</p>
    <ul>
        <li><strong>Assessment Questionnaire</strong> -- o seletor de maturidade mostra seus nomes de rótulo nos botões e nas dicas.</li>
        <li><strong>Painel CSF Maturity Score</strong> -- a pontuação geral e as pontuações de domínio são relatadas com base no seu máximo configurado (4,0 ou 5,0).</li>
        <li><strong>Página Frameworks</strong> -- a maturidade média por framework mostra "X.XX / 4.00" ou "X.XX / 5.00".</li>
        <li><strong>Relatório PDF de avaliação</strong> -- as caixas de nível, rótulos de nível e larguras de barra usam seus níveis e rótulos configurados.</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Desativar o recurso</strong> restaura o comportamento padrão de 4 níveis em todos os lugares. Os dados históricos de avaliação já armazenados (classificações de maturidade 1&ndash;4) não são alterados -- as respostas existentes simplesmente mapeiam para os rótulos padrão novamente.
    </div>
</div>

<div class="doc-section" id="workflow-rules">
    <h2>Regras de Fluxo de Trabalho</h2>
    <p>As regras de fluxo de trabalho criam avaliações de acompanhamento para você. Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Regras de fluxo de trabalho</span>. Os administradores e os usuários do Cyber TPRM podem gerenciá-las.</p>

    <h3>Como as regras funcionam</h3>
    <p>Cada regra tem três partes:</p>
    <ul>
        <li><strong>Acionador:</strong> a integração de um fornecedor é aprovada ou um modelo de avaliação escolhido é concluído.</li>
        <li><strong>Condição:</strong> sempre, ou somente quando uma pergunta é igual a um valor. Por exemplo: o fornecedor respondeu que o produto dele usa IA.</li>
        <li><strong>Ação:</strong> uma ou mais avaliações são criadas e enviadas por e-mail ao <span class="field-label">Contato do Fornecedor</span>, à <span class="field-label">Parte Interessada</span> ou ao <span class="field-label">Criador da Avaliacao</span>.</li>
    </ul>

    <h3>Cadeias</h3>
    <p>Quando uma avaliação criada por uma regra é concluída, as regras daquele modelo são executadas em seguida, de modo que você pode montar uma cadeia. Uma proteção contra loops interrompe regras que acionariam umas às outras indefinidamente.</p>

    <h3>Criação de uma regra</h3>
    <ol class="steps">
        <li>Clique em <span class="btn-label">+ Criar Regra</span> e informe um <span class="field-label">Nome da Regra</span>.</li>
        <li>Escolha o acionador.</li>
        <li>Escolha a condição: sempre, ou uma pergunta e o valor ao qual ela deve ser igual.</li>
        <li>Marque as avaliações a criar e escolha quem as recebe.</li>
        <li>Clique em <span class="btn-label">Criar Regra</span>. Você pode desabilitar, editar ou excluir uma regra depois.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Toda aprovação conta.</strong> As regras são executadas quer o fornecedor seja aprovado na própria página, quer em massa na lista de fornecedores.
    </div>
</div>

<div class="doc-section" id="admin-ai-costs">
    <h2>Uso e Limites de Custo de IA</h2>
    <p>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integração de IA</span> para gerenciar as configurações da plataforma de IA e monitorar os gastos.</p>
    <h3>Uso e tarifas</h3>
    <p>O cartão <strong>Uso, custo e limite mensal de IA</strong> mostra o uso de IA deste mês por recurso e quanto custou, com uma projeção até o fim do mês. Para cada plataforma, você pode informar as tarifas do seu provedor: dólares americanos por <strong>1 milhão</strong> de tokens de entrada e de saída, e por 1.000 buscas na web. O <span class="field-label">Estimador de custos</span> calcula o preço do uso deste mês em cada plataforma, para você comparar antes de trocar.</p>
    <h3>Limite mensal</h3>
    <p>Defina o <span class="field-label">Limite mensal de IA</span> em dólares americanos ou em tokens, ou deixe sem limite. Quando o uso o atinge, todos os recursos de IA param até o primeiro dia do mês seguinte. <span class="field-label">Avisar em (% do limite)</span> exibe um aviso antes disso, e você pode pausar tarefas em segundo plano, como a revisão de privacidade de fornecedores, nesse ponto para reservar o restante para as pessoas. Clique em <span class="btn-label">Salvar tarifas e limite</span>.</p>
    <div class="callout callout-info">
        <strong>Nota de privacidade:</strong> as respostas de avaliações, os dados de fornecedores e, quando a revisão de contratos com IA está ativada, o texto dos contratos são enviados à plataforma de IA que você configurar. Verifique o seu contrato com esse provedor.
    </div>
</div>

<div class="doc-section" id="admin-email">
    <h2>Configuração de E-mail</h2>
    <p>Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de e-mail</span>. O e-mail é enviado pelo <strong>Microsoft 365 (API Graph)</strong> ou por um servidor <strong>SMTP</strong> (host, porta, nome de usuário, senha, criptografia e endereço do remetente). Clique em <span class="btn-label">Salvar Configurações de E-mail</span> e depois envie um e-mail de teste. As outras abas contêm o texto dos e-mails e as configurações de atualizações de compras, alertas de violação e Shadow SaaS.</p>
</div>

<div class="doc-section" id="admin-saml">
    <h2>SAML / SSO</h2>
    <p><strong>Somente um superadministrador pode abrir esta página.</strong></p>
    <p>Configure o logon único usando SAML 2.0. Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO SAML</span>. Isso permite que os usuários façam login usando o provedor de identidade da sua organização (Okta, Microsoft Entra ID etc.).</p>
    <ol class="steps">
        <li>Marque <span class="field-label">Enable SAML 2.0</span>.</li>
        <li>Preencha todos os campos obrigatórios do provedor de identidade (<span class="field-label">Entity ID do IdP</span>, <span class="field-label">URL de Single Sign-On do IdP</span>, <span class="field-label">Certificado X.509 do IdP</span>) e os campos do provedor de serviços (<span class="field-label">Entity ID do SP</span>, <span class="field-label">URL do Assertion Consumer Service do SP</span>). O SSO só é ativado quando <strong>Todos</strong> esses campos estão preenchidos; um formulário preenchido parcialmente permanece desabilitado.</li>
        <li>Clique em <span class="btn-label">Guardar Configuracao SAML</span>.</li>
    </ol>

    <h3>Executando login local e SSO juntos</h3>
    <p>Por padrão, habilitar o SSO <strong>não</strong> desativa o formulário local de usuário/senha &mdash; a página de login mostra um botão <strong>Sign in with SSO</strong> <em>e</em> uma opção de login local, portanto ambos funcionam lado a lado. O comportamento é controlado por um único interruptor de login local:</p>
    <table>
        <tr><th>Modo</th><th>O Que os Usuários Veem</th></tr>
        <tr><td><strong>Login local habilitado</strong> (padrão)</td><td>Botão SSO <em>e</em> o formulário de usuário/senha. Use isso para executar ambos ao mesmo tempo.</td></tr>
        <tr><td><strong>Login local desabilitado</strong> (somente SSO)</td><td>O SSO é o único caminho para usuários normais. A conta de <strong>admin de break-glass</strong> designada ainda pode fazer login localmente, para que um provedor de identidade com falha nunca bloqueie todos.</td></tr>
    </table>
    <p>Se o SAML não estiver realmente configurado, o interruptor é ignorado e o login local sempre permanece disponível (rede de segurança anti-bloqueio).</p>

    <h3>Break-glass: permitir SAML e login local juntos (arquivo de configuração)</h3>
    <p>O interruptor de login local pode ser definido de duas maneiras. A configuração do arquivo de configuração, quando presente, <strong>tem precedência sobre o valor do banco de dados</strong> &mdash; um controle de break-glass que não precisa de acesso ao banco de dados, para que você sempre possa restaurar o login local mesmo que o SSO esteja com problemas.</p>
    <table>
        <tr><th>Onde</th><th>Como</th></tr>
        <tr><td>Página Admin &rarr; SSO SAML</td><td>No cartão <strong>Definicoes de Ligacao</strong>, marque ou desmarque <span class="field-label">Permitir inicio de sessao local com nome de utilizador/palavra-passe (alem do SSO)</span> e clique em <span class="btn-label">Guardar Configuracao SAML</span>. Isso grava a configuração <code>local_login_enabled</code> (habilitada por padrão); não é necessário SQL.</td></tr>
        <tr><td>Arquivo de configuração (prevalece se definido)</td><td>Em <code>config/config.php</code>, no bloco <code>auth</code>, defina <code>'local_login_enabled' =&gt; true</code> para manter o login local sempre disponível (tanto local quanto SSO), ou <code>false</code> para somente SSO. Isso <strong>substitui</strong> o interruptor acima; enquanto está definido, a caixa de seleção na página SAML é exibida como somente leitura. Remova a linha para gerenciá-la pela interface novamente. Reinicie o container após editar <code>config.php</code>.</td></tr>
    </table>
    <p>Para executar <strong>tanto o SAML quanto o login local</strong> sem alterações no banco de dados, configure o SAML como acima e adicione isto ao bloco <code>auth</code> de <code>config/config.php</code>, depois reinicie o container:</p>
    <pre><code>'auth' =&gt; [
    // ...
    // Break-glass: true = local login always available alongside SSO;
    // false = SSO-only (break-glass admin can still log in locally).
    'local_login_enabled' =&gt; true,
],</code></pre>
</div>

<div class="doc-section" id="admin-ai">
    <h2>Integração de IA</h2>
    <p>Ative os recursos com IA, incluindo o refinamento de observações de avaliações, sugestões de controles, comentários sobre fornecedores, explicações em linguagem simples dos resultados FAIR (a IA nunca define nem altera um valor), revisão de contratos, revisão de privacidade de fornecedores e auxílio com a linguagem de relatórios. Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integração de IA</span> para escolher um provedor e informar a chave de API dele. Somente uma plataforma fica ativa de cada vez. O modelo FAIR / Structured Output aplica-se somente ao OpenWebUI.</p>
    <p>Plataformas de IA suportadas:</p>
    <ul>
        <li><strong>Anthropic (Claude)</strong> &mdash; conecta-se diretamente à API nativa do Claude (ex.: <code>claude-opus-4-8</code>). Cole sua chave de API Anthropic; o endpoint usa por padrão a URL padrão de Mensagens. Suporta <strong>pesquisa web</strong> ao vivo, portanto os Alertas de Violação e varreduras OSINT são fundamentados em fontes atuais e citadas.</li>
        <li><strong>OpenAI (ChatGPT)</strong> &mdash; conecta-se diretamente ao OpenAI (ex.: <code>gpt-4o</code>). Cole sua chave de API OpenAI. Para varreduras de Violação &amp; OSINT, usa um modelo com capacidade de pesquisa web (padrão <code>gpt-4o-search-preview</code>) para que essas varreduras sejam fundamentadas em fontes ao vivo.</li>
        <li><strong>OpenWebUI</strong> &mdash; token bearer JWT contra um endpoint compatível com OpenAI.</li>
        <li><strong>LibreChat</strong> &mdash; autenticação por chave de API, baseada em agente; o agente gerencia seu próprio modelo e amostragem.</li>
        <li><strong>Custom</strong> &mdash; cole um modelo de cabeçalhos + corpo estilo curl para qualquer outro endpoint compatível com OpenAI (ou orquestrador).</li>
    </ul>
    <p><strong>Escolhendo &amp; carregando um modelo:</strong> após inserir e <strong>salvar</strong> uma chave, clique em <span class="btn-label">Load models</span> para buscar a lista de modelos. O botão está nos cartões OpenWebUI e OpenAI e ao lado do campo compartilhado de modelo FAIR, que se aplica somente ao OpenWebUI. Para Anthropic, digite o nome do modelo diretamente (ex.: <code>claude-opus-4-8</code>).</p>
    <p><strong>Fundamentação de Alertas de Violação:</strong> os scanners de Violação &amp; OSINT precisam de um provedor capaz de pesquisar na web. <strong>Anthropic (Claude)</strong> e <strong>OpenAI (ChatGPT)</strong> fundamentam nativamente; OpenWebUI / LibreChat fundamentam apenas se o agente subjacente tiver navegação; a plataforma Custom fundamenta apenas quando uma URL de Pesquisa Web está configurada.</p>
    <p>O provedor de IA ativo também alimenta a <strong>tradução automática das perguntas de avaliação</strong> (veja <a href="#language">Alterando Seu Idioma</a>).</p>
</div>

<!-- ================================================================
     LARGE DATABASE BACKUPS
     ================================================================ -->
<div class="doc-section" id="admin-backup">
    <h2>Backups &amp; Restaurações de Banco de Dados Grandes</h2>
    <p><strong>Somente um superadministrador pode abrir esta página.</strong></p>
    <p>O backup e a restauração (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Backup do banco de dados</span>) lidam com <strong>bancos de dados de vários gigabytes</strong> e com registros individuais próximos de <strong>1&nbsp;GB</strong>. Crie um backup e baixe-o antes de cada atualização, e mantenha uma cópia fora do servidor. A restauração substitui todos os dados atuais; você digita <code>RESTORE</code> para confirmar.</p>
    <div class="callout callout-info">
        <strong>Para bancos de dados muito grandes:</strong> Um backup ou restauração de um arquivo de vários gigabytes pode demorar &mdash; deixe a página aberta até que termine. Conjuntos de dados extremamente grandes (dezenas de gigabytes) são melhor restaurados pela linha de comando do servidor.
    </div>
</div>

<div class="doc-section" id="admin-updates">
    <h2>Atualizando a Plataforma</h2>
    <p>Os administradores podem verificar se há novas versões na plataforma. Vá para <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Versão</span>.</p>
    <ol class="steps">
        <li>O cartão <strong>Estado Atual</strong> mostra a sua <span class="field-label">Versão Instalada</span> e se há uma mais nova disponível.</li>
        <li>A página consulta o registro de imagens cada vez que você a abre. Se o seu registro exigir login, abra <strong>Registry credentials</strong> no cartão <span class="field-label">Servidor de Atualização</span>. O endereço do registro em si é fixo.</li>
        <li>Abra as etapas de atualização recomendadas na página e siga-as no host: faça backup, baixe a nova imagem e substitua o contêiner.</li>
    </ol>
    <p><strong>Atualização no host ou botão Atualizar?</strong> A atualização no host substitui o contêiner inteiro, incluindo o sistema operacional e suas correções de segurança. O botão Atualizar substitui somente os arquivos do aplicativo.</p>
    <div class="callout callout-danger">
        <strong>Migração para a 3.1.0 a partir da 3.0.1 ou anterior:</strong> use a atualização no host. A primeira inicialização atualiza a pasta do banco de dados para o MariaDB 11.8. Isso não pode ser revertido, e uma imagem mais antiga não consegue mais abrir essa pasta. Crie um backup em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Backup do banco de dados</span> e baixe-o antes. Nunca execute <code>docker compose down -v</code>: isso exclui o seu banco de dados.
    </div>
</div>


<!-- ================================================================
     FAQ (SEARCHABLE)
     ================================================================ -->
<div class="doc-section" id="faq">
    <h2>Perguntas Frequentes</h2>
    <p>Digite uma palavra-chave abaixo para filtrar as perguntas instantaneamente &mdash; por exemplo <em>idioma</em>, <em>VID</em>, <em>integração</em>, <em>Grip</em> ou <em>senha</em>.</p>
    <div class="faq-search-wrap">
        <input type="text" id="faqSearch" class="faq-search" placeholder="Pesquisar nas perguntas frequentes&hellip;" aria-label="Search frequently asked questions" autocomplete="off">
    </div>
    <p class="faq-count" id="faqCount"></p>
    <div id="faqList">

        <details class="faq-item"><summary>Os usuários podem fazer login com SSO e uma senha local ao mesmo tempo?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Sim. Ativar o SAML/SSO <strong>não</strong> desativa o login local por padrão: a página de login mostra um botão <strong>Entrar com SSO</strong> e, junto, uma opção de usuário/senha local. Você controla isso com a caixa de seleção <strong>Permitir inicio de sessao local com nome de utilizador/palavra-passe</strong> na página <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SSO SAML</span> (deixe-a marcada para usar os dois; desmarque-a para somente SSO, caso em que o administrador de emergência ainda pode fazer login localmente). Como controle de emergência sem banco de dados, a mesma configuração pode ser forçada em <code>config/config.php</code> por meio de <code>'local_login_enabled' =&gt; true</code>, que tem precedência sobre a caixa de seleção. Consulte <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>O SSO está mal configurado e ninguém consegue fazer login. Como faço para entrar novamente?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Use o controle de break-glass: em <code>config/config.php</code>, no bloco <code>auth</code>, defina <code>'local_login_enabled' =&gt; true</code> e reinicie o container. Isso reativa o formulário local de usuário/senha independentemente da configuração do banco de dados, para que você possa fazer login e corrigir a configuração SAML. Veja <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>Como altero o idioma da plataforma?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>Clique em <strong>Profile</strong> (canto superior direito), abra o cartão <strong>Language Preference</strong>, escolha seu idioma e clique em <strong>Update Language</strong>. Isso altera apenas a sua própria tela. Veja <a href="#language">Alterando Seu Idioma</a>.</p></div></details>

        <details class="faq-item"><summary>Quais idiomas são suportados?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>Inglês, Espanhol, Italiano, Ucraniano, Chinês (Simplificado), Hindi, Francês e Português. Seu administrador decide quais desses aparecem na sua lista; o inglês está sempre disponível.</p></div></details>

        <details class="faq-item"><summary>Alterei meu idioma, mas alguns textos ainda estão em inglês. Por quê?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>Algumas coisas diferentes podem permanecer em inglês mesmo depois de você trocar de idioma:</p>
            <ul>
                <li><strong>Texto da interface que ainda não foi traduzido.</strong> Menus, botões e rótulos são traduzidos sempre que existe uma tradução para o seu idioma. Se uma determinada string ainda não foi traduzida para o seu idioma, ela recorre ao inglês em vez de exibir um espaço em branco &mdash; portanto você pode ver algum rótulo ocasional em inglês.</li>
                <li><strong>Qualquer coisa que foi digitada.</strong> O conteúdo que você ou seus fornecedores inserem &mdash; nomes de fornecedores, notas, nomes de documentos enviados, respostas de texto livre &mdash; é exibido exatamente como foi escrito, em qualquer idioma que tenha sido.</li>
                <li><strong>Perguntas de avaliação sem um provedor de IA.</strong> O texto das <em>perguntas</em> de avaliação de fornecedores é traduzido automaticamente apenas quando o seu administrador configurou um provedor de IA; sem um, as perguntas permanecem no idioma em que foram redigidas. Os valores de resposta armazenados sempre permanecem em inglês para que a pontuação permaneça consistente.</li>
                <li><strong>E-mails e alguns componentes de terceiros</strong> não são controlados pela sua configuração de idioma.</li>
            </ul>
            <p>Se você vir um rótulo de interface que deveria estar traduzido, mas não está, avise o seu administrador para que o texto ausente possa ser adicionado.</p></div></details>

        <details class="faq-item"><summary>Por que não consigo enviar meu fornecedor para revisão?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>Um fornecedor só pode ser enviado quando tiver concluído a <strong>Procurement Onboarding</strong> (definida como <strong>Yes</strong>) e tiver um <strong>Vendor ID (VID)</strong> válido de 4&ndash;8 dígitos. Abra o fornecedor, preencha ambos no cartão <strong>Vendor Information</strong>, salve e clique em <strong>Submit for Review</strong>. Veja <a href="#onboarding-workflow">Integração de Fornecedor</a> e <a href="#troubleshooting">Solução de Problemas</a>.</p></div></details>

        <details class="faq-item"><summary>O que é um Vendor ID (VID) e onde o obtenho?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>O VID é um número de 4&ndash;8 dígitos atribuído ao fornecedor pelo seu sistema de compras quando o fornecedor é integrado. Ele vincula o fornecedor aqui aos seus registros de compras e financeiros. Se você não tem um, o fornecedor ainda não concluiu a integração de compras.</p></div></details>

        <details class="faq-item"><summary>O campo no meu fornecedor diz "VSU Onboarded", mas o guia diz "Integracao de Aquisicoes". Qual é o certo?<span class="faq-tag">Integração</span></summary>
            <div class="faq-body"><p>São o mesmo campo. Ele foi renomeado para o nome mais claro <strong>"Integracao de Aquisicoes"</strong>. Um modelo criado em uma versão anterior ainda pode mostrar o nome antigo; um administrador pode alterar o texto da pergunta no Construtor de modelos.</p></div></details>

        <details class="faq-item"><summary>Não vejo a seção Jurídico na barra lateral. Por quê?<span class="faq-tag">Jurídico</span></summary>
            <div class="faq-body"><p>Ela aparece somente quando um administrador ativou o módulo CCPA ou CLM em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span>, e somente para pessoas cujo grupo pode usá-la. Consulte <a href="#legal-overview">A seção Jurídico</a>.</p></div></details>

        <details class="faq-item"><summary>Quem pode ver e editar contratos?<span class="faq-tag">Jurídico</span></summary>
            <div class="faq-body"><p>Por padrão, o Jurídico e os administradores gerenciam contratos, o Cyber TPRM lê e comenta, e Compras trabalha no recebimento e na elaboração e lê o restante. O Jurídico pode escolher uma política mais rigorosa ou restringir um único contrato. Consulte <a href="#legal-clm-access">Política de acesso a contratos</a>.</p></div></details>

        <details class="faq-item"><summary>Qual é a diferença entre os Contratos de Compras e os Contratos (CLM) do Jurídico?<span class="faq-tag">Jurídico</span></summary>
            <div class="faq-body"><p><span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Contratos (CLM)</span> é onde um contrato é redigido, negociado, assinado e renovado. <span class="menu-label">Compras</span> &rarr; <span class="menu-label">Contratos</span> lista os documentos contratuais arquivados nos fornecedores. Um contrato assinado no CLM é arquivado ali automaticamente, com a mesma data de vencimento.</p></div></details>

        <details class="faq-item"><summary>Como sei se um fornecedor está sujeito à CCPA?<span class="faq-tag">Jurídico</span></summary>
            <div class="faq-body"><p>Veja o cartão <strong>Privacidade da Califórnia (CCPA)</strong> na página do fornecedor ou abra <span class="menu-label">Jurídico</span> &rarr; <span class="menu-label">Fornecedores CCPA</span>. O status vem das respostas de integração ou foi definido manualmente. Consulte <a href="#legal-ccpa">Fornecedores CCPA</a>.</p></div></details>

        <details class="faq-item"><summary>Onde assino um contrato?<span class="faq-tag">Jurídico</span></summary>
            <div class="faq-body"><p>Se você é um Signatário autorizado, abra <span class="menu-label">Assinaturas pendentes</span> no topo da barra lateral. Todos os demais assinam pelo link no e-mail. Consulte <a href="#legal-clm-signing-authorities">Signatários autorizados</a> e <a href="#legal-contract-signature">Assinatura eletrônica</a>.</p></div></details>

        <details class="faq-item"><summary>O que significa "AI Review" para um fornecedor?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>É um status de revisão separado para fornecedores cujos serviços usam IA, para que possam ser rastreados separadamente das revisões comuns. Um usuário Cyber TPRM ou admin move um fornecedor para ele com o link <strong>Force AI Review</strong>. Veja <a href="#ai-review">Revisão de IA para Fornecedores</a>.</p></div></details>

        <details class="faq-item"><summary>Não vejo o link "Force AI Review". Por quê?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>Ele só aparece quando você tem permissão de aprovação, o campo <strong>Services Use AI</strong> do fornecedor é <strong>Yes</strong> e o fornecedor ainda não está em AI Review.</p></div></details>

        <details class="faq-item"><summary>O que é a página Procurement Cyber Status?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>Uma página em linguagem simples (<strong>TPRM &rarr; Procurement &rarr; Cyber Status</strong>) onde compras pode ver quais fornecedores a equipe cibernética está revisando e ler atualizações com data que a equipe cibernética publica. Veja <a href="#procurement-cyber-status">Status Cibernético de Compras</a>.</p></div></details>

        <details class="faq-item"><summary>Como compras recebe e-mails de atualização?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>Um administrador ativa o <strong>Procurement Update Digest</strong> em <strong>Admin &rarr; Email Settings</strong> e adiciona endereços de destinatários. É enviado por e-mail semanalmente (por padrão, segundas-feiras às 7:00) e também pode ser enviado sob demanda.</p></div></details>

        <details class="faq-item"><summary>O que é o Grip e o que ele faz aqui?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>O Grip Security descobre aplicativos SaaS usados em toda a sua organização. Quando conectado (<strong>Admin &rarr; Shadow SaaS</strong>), a plataforma puxa automaticamente esses aplicativos, suas contagens de usuários, pontuações de risco e alertas para sua lista Shadow SaaS. Veja <a href="#shadow-saas-grip">Integração Grip Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>Qual é a diferença entre as integrações Grip e Hero?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Ambas alimentam a mesma lista de Shadow SaaS a partir de um serviço de descoberta de terceiros &mdash; Grip Security ou HERO Security &mdash; e ambas compartilham o bloqueio Zscaler e o trabalho de Rehydration Agendada. Elas são <strong>mutuamente exclusivas</strong>: habilitar uma desativa a outra, portanto você executa o provedor que sua organização usa. Veja <a href="#shadow-saas-hero">Integração Hero Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>Meu "Test Connection" do Grip falhou. O que devo verificar?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Confirme que o <strong>Server (Tenant Base URL)</strong> termina em <code>/public/saas</code>, que o <strong>API Token</strong> está atualizado e que seu servidor pode alcançar o endpoint do Grip. Um erro de token reporta <em>"Unauthorized — token rejected"</em>; um erro de URL reporta <em>"Endpoint not found — check base URL"</em>.</p></div></details>

        <details class="faq-item"><summary>O que a integração Zscaler faz?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Quando você <strong>Deny</strong> um aplicativo não autorizado, a plataforma pode adicionar seu domínio web a uma categoria de URL de bloqueio na sua conta Zscaler para que as pessoas não possam acessá-lo. Clicar em <strong>Allow</strong> em um aplicativo negado posteriormente o integra como fornecedor e remove o bloqueio. Veja <a href="#zscaler">Integração de Bloqueio Zscaler</a>.</p></div></details>

        <details class="faq-item"><summary>Qual é a diferença entre Allow, Deny e Dismiss em um aplicativo Shadow SaaS?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p><strong>Permitir</strong> inicia a integração do aplicativo como fornecedor; <strong>Negar</strong> o marca como não autorizado (e pode bloqueá-lo no Zscaler); <strong>Ignorar</strong> o oculta da lista. Os aplicativos ignorados continuam ignorados mesmo após sincronizações futuras.</p></div></details>

        <details class="faq-item"><summary>Como encontro rapidamente uma página ou configuração?<span class="faq-tag">Geral</span></summary>
            <div class="faq-body"><p>Pressione <code>/</code> ou <code>Ctrl+K</code>, ou clique em <span class="btn-label">Buscar</span> no topo da barra lateral, e digite parte do nome.</p></div></details>

        <details class="faq-item"><summary>Quem pode ver o módulo GRC?<span class="faq-tag">Access</span></summary>
            <div class="faq-body"><p>Usuários nos grupos <strong>Administrator</strong>, <strong>Cyber GRC</strong> ou <strong>Auditor</strong> veem o módulo completo. Os GRC Contributors veem um menu GRC mais curto, com Task Inbox, Assessment Questionnaire e Risk Register. Se não vir o módulo, peça ao seu administrador para adicioná-lo ao grupo certo. Veja <a href="#roles">Funções de Usuário &amp; Permissões</a>.</p></div></details>

        <details class="faq-item"><summary>Como ativo a autenticação de dois fatores (2FA)?<span class="faq-tag">Account</span></summary>
            <div class="faq-body"><p>Abra <strong>Profile</strong> e use o cartão <strong>Two-Factor Authentication (TOTP)</strong> para ativá-la com um aplicativo autenticador como Google Authenticator ou Microsoft Authenticator.</p></div></details>

        <details class="faq-item"><summary>Posso salvar ou imprimir esta documentação?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Sim. Um administrador pode. No produto, ele abre <strong>Documentation</strong> na barra lateral esquerda (somente administradores têm este link) e clica em <strong>Download PDF</strong> no topo daquela página. Isso produz um documento formatado com uma página de capa, índice e números de página.</p></div></details>

        <details class="faq-item"><summary>Como sei qual versão estou executando?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Os administradores podem verificar em <strong>Admin &rarr; Versão</strong>. Este guia descreve a <strong>v3.1.0</strong>. Consulte <a href="#admin-updates">Atualização da plataforma</a>.</p></div></details>

    </div>
    <p class="faq-no-results" id="faqNoResults">Nenhuma pergunta corresponde à sua pesquisa. Tente uma palavra-chave diferente.</p>
</div>


<!-- ================================================================
     TROUBLESHOOTING
     ================================================================ -->
<div class="doc-section" id="troubleshooting">
    <h2>Solução de Problemas</h2>

    <h3>Por que a integração via compras é importante (a regra de VID &amp; Procurement Onboarding)</h3>
    <p>Esta é a única coisa mais comum que impede um fornecedor de avançar, então vale a pena entender. O botão <strong>Submit for Review</strong> em um fornecedor em rascunho <strong>não funcionará</strong> até que dois dados de compras sejam registrados no fornecedor:</p>
    <ul>
        <li><strong>Procurement Onboarding = Yes</strong> &mdash; confirmação de que o fornecedor foi configurado e verificado pelo processo de compras da sua organização.</li>
        <li>Um <strong>Vendor ID (VID)</strong> válido &mdash; o número de 4&ndash;8 dígitos que compras atribui ao fornecedor.</li>
    </ul>
    <p>Por que impor isso? Porque o VID é a chave compartilhada que vincula este fornecedor aos registros de compras, finanças e contratos. Se a equipe cibernética revisasse e aprovasse um fornecedor que compras nunca integrou, você acabaria com fornecedores duplicados ou "fantasmas", trabalho de segurança que não pode ser vinculado a uma ordem de compra real e relatórios que não conciliam. Exigir a integração de compras <em>primeiro</em> mantém a revisão de segurança e o registro de compras apontando para o mesmo fornecedor real.</p>
    <div class="callout callout-warning">
        <strong>Corrija:</strong> Abra o fornecedor e, no cartão <strong>Vendor Information</strong>, defina <strong>Procurement Onboarding</strong> como <strong>Yes</strong> e insira o <strong>Vendor ID (VID)</strong> de 4&ndash;8 dígitos do seu sistema de compras. Salve e clique em <strong>Submit for Review</strong> novamente. Se você ainda não tem um VID, o fornecedor não concluiu a integração de compras &mdash; comece por aí.
    </div>

    <h3>Problemas comuns e como resolvê-los</h3>
    <table class="doc-table">
        <tr><th>Sintoma</th><th>Causa provável &amp; solução</th></tr>
        <tr><td>"Cannot submit: Vendor must be onboarded at VSU before submission&hellip;"</td><td>O campo <strong>Procurement Onboarding</strong> não está definido como <strong>Yes</strong>. Defina como Yes no cartão Vendor Information e salve.</td></tr>
        <tr><td>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits)&hellip;"</td><td>O <strong>Vendor ID</strong> está ausente ou não tem 4&ndash;8 dígitos. Insira um VID válido de compras.</td></tr>
        <tr><td>"Only draft requests can be submitted for review."</td><td>O fornecedor já passou de Draft. Você só pode enviar uma solicitação que ainda está com status <strong>Draft</strong>.</td></tr>
        <tr><td>O botão <strong>Submit for Review</strong> não está visível</td><td>Ele só aparece para fornecedores em <strong>Draft</strong> quando você tem permissão de edição.</td></tr>
        <tr><td>O link <strong>Force AI Review</strong> não aparece</td><td>Defina <strong>Services Use AI</strong> como <strong>Yes</strong> no fornecedor antes de forçar o AI Review.</td></tr>
        <tr><td>"Muitas tentativas de login. Aguarde alguns minutos e tente novamente."</td><td>Muitas senhas erradas para este nome de usuário vieram do seu endereço de rede. Aguarde, no máximo o tempo de bloqueio (30 minutos por padrão), e tente novamente com a senha certa.</td></tr><tr><td>"Account is locked. Please try again in ... minute(s)."</td><td>As tentativas erradas atingiram o limite definido em <strong>Admin &rarr; Geral</strong>. Aguarde o tempo mostrado ou peça a um administrador para clicar em <span class="btn-label">Desbloquear</span> ao lado do seu nome em <strong>Admin &rarr; Usuários</strong>. Definir uma nova senha também encerra o bloqueio. Somente um superadministrador pode desbloquear a conta de um administrador.</td></tr><tr><td>Não consigo ver o módulo GRC na barra lateral</td><td>Você precisa estar no grupo <strong>Administrator</strong>, <strong>Cyber GRC</strong> ou <strong>Auditor</strong>. Fale com um administrador. Os GRC Contributors veem um menu GRC mais curto: Task Inbox, Assessment Questionnaire e Risk Register.</td></tr>
        <tr><td>Minha alteração de idioma não foi salva</td><td>Certifique-se de ter clicado em <strong>Update Language</strong> (não apenas alterado o menu suspenso), e que o idioma está habilitado pelo seu administrador.</td></tr>
        <tr><td>O "Test Connection" do Grip falha</td><td>Verifique se a URL base termina em <code>/public/saas</code> e se o token de API é válido e atual.</td></tr>
        <tr><td>Negar um aplicativo Shadow SaaS não o bloqueou no Zscaler</td><td>O bloqueio Zscaler deve estar habilitado e configurado, e a <strong>URL Category</strong> nomeada já deve existir no Zscaler.</td></tr>
        <tr><td>Compras não recebeu o e-mail de resumo</td><td>Em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Configurações de e-mail</span>, abra a aba <strong>Procurement</strong> e confirme que o resumo está habilitado com destinatários, que o trabalho <strong>Procurement Update Digest</strong> está ativado em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Agendador</span> e que um e-mail de teste chega.</td></tr>
        <tr><td>O botão Atualizar diz "Não foi possível obter o manifesto"</td><td>Um problema de rede ao acessar o registro de imagens. Em <strong>Admin &rarr; Versão</strong>, o cartão <strong>Servidor de Atualização</strong> mostra o nome do registro, que não pode ser alterado. Verifique se o servidor consegue acessar esse endereço e, se o registro exigir login, se as <strong>Registry credentials</strong> nessa página estão corretas.</td></tr>
        <tr><td>A seção Jurídico não aparece na barra lateral</td><td>Ative o módulo CCPA ou CLM em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span> e verifique se você está no grupo <strong>Jurídico</strong> (ou em outro grupo que possa usá-la).</td></tr>
        <tr><td>Não consigo mover um contrato para Pronto para assinatura</td><td>A versão mais recente ainda tem alterações controladas, comentários ou texto oculto, falta uma aprovação ou é exigida uma revisão final. A página do contrato informa o motivo.</td></tr>
        <tr><td>Não consigo editar um contrato nem enviar arquivos para ele</td><td>Ele está bloqueado para assinatura, aguardando assinatura ou em um status em que somente o Jurídico edita. O Jurídico pode conceder a um usuário de Compras acesso de edição no contrato. Isso não é possível depois que o contrato é executado, expira ou é rescindido.</td></tr>
        <tr><td>"Não vinculado a um fornecedor" em um contrato</td><td>O fornecedor foi digitado, mas não escolhido na lista. Edite os detalhes do contrato, digite o nome e selecione o fornecedor.</td></tr>
        <tr><td>A Revisão com IA não é oferecida em um contrato</td><td>Ative <span class="field-label">Revisão de contratos com IA</span> em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Recursos</span> e configure uma plataforma em <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integração de IA</span>. Um limite mensal atingido também a interrompe.</td></tr>
        <tr><td>O Acrobat Sign responde "invalid request" ao conectar</td><td>Informe o endereço próprio da sua conta em <span class="field-label">Endereço de login da conta (opcional)</span>. Consulte <a href="#legal-clm-acrobat-sign">Conector do Adobe Acrobat Sign</a>.</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>Ainda com problemas?</strong> Anote a mensagem exata na tela e em qual página você estava, depois entre em contato com o administrador da plataforma. Os administradores podem revisar <strong>Admin &rarr; Activity Log</strong> para obter detalhes.
    </div>
</div>


<!-- ================================================================
     GLOSSARY
     ================================================================ -->
<div class="doc-section" id="glossary">
    <h2>Glossário</h2>
    <table class="doc-table">
        <tr><th>Termo</th><th>Definição</th></tr>
        <tr><td><strong>ACL</strong></td><td>Access Control List &mdash; define quais ações os usuários de um grupo podem realizar</td></tr>
        <tr><td><strong>Action Plan</strong></td><td>Uma aba por fornecedor para agendar ações de acompanhamento (contatar, enviar avaliação, forçar revisão anual) com datas de prazo, responsáveis e notas de status; disparada diariamente pelo trabalho Vendor Remediation Schedule</td></tr>
        <tr><td><strong>AI Review</strong></td><td>Um status de integração de fornecedor para fornecedores cujos serviços usam IA, rastreado separadamente durante a revisão</td></tr>
        <tr><td><strong>Avaliação</strong></td><td>Uma análise de conformidade em um momento específico usando o questionário unificado</td></tr>
        <tr><td><strong>CCPA</strong></td><td>Lei de Privacidade do Consumidor da Califórnia: uma lei que dá aos residentes da Califórnia direitos sobre suas informações pessoais e define termos para os contratos com fornecedores (consulte <a href="#legal-ccpa">Fornecedores CCPA</a>)</td></tr>
        <tr><td><strong>Certificado de conclusão</strong></td><td>O registro de quem assinou um contrato, quando e como, adicionado a um contrato assinado</td></tr>
        <tr><td><strong>CIS Controls</strong></td><td>Controles do Center for Internet Security &mdash; um conjunto priorizado de boas práticas de segurança</td></tr>
        <tr><td><strong>CLM</strong></td><td>Gestão do Ciclo de Vida de Contratos: o módulo para redigir, negociar, assinar e renovar contratos (consulte <a href="#legal-contracts">Contratos (CLM)</a>)</td></tr>
        <tr><td><strong>CMMC</strong></td><td>Cybersecurity Maturity Model Certification &mdash; exigido para contratantes do Departamento de Defesa dos EUA</td></tr>
        <tr><td><strong>COI</strong></td><td>Certificado de seguro: comprovante da cobertura que um fornecedor mantém (consulte <a href="#legal-clm-insurance">Certificados de seguro</a>)</td></tr>
        <tr><td><strong>Status de Conformidade</strong></td><td>Se um requisito está Conforme, Parcial, Não Conforme, Não se aplica ou Não Avaliado</td></tr>
        <tr><td><strong>Control</strong></td><td>Uma medida de segurança específica implementada para atender aos requisitos de conformidade</td></tr>
        <tr><td><strong>Crosswalk</strong></td><td>Um mapeamento entre dois frameworks mostrando quais requisitos se sobrepõem</td></tr>
        <tr><td><strong>CSF</strong></td><td>NIST Cybersecurity Framework &mdash; um framework amplamente utilizado de gestão de risco de cibersegurança</td></tr>
        <tr><td><strong>Custom Field / Custom Data</strong></td><td>Um campo de integração específico da organização sem uma coluna padrão de fornecedor; capturado por fornecedor e exibido na aba Custom Data do fornecedor, com visibilidade por função (veja <a href="#custom-onboarding">Campos de Integração Personalizados</a>)</td></tr>
        <tr><td><strong>Domain</strong></td><td>Uma categoria de perguntas de segurança (ex.: Governance, Identity &amp; Access Management)</td></tr>
        <tr><td><strong>Evidence</strong></td><td>Documentos, capturas de tela ou arquivos que comprovam uma afirmação de conformidade</td></tr>
        <tr><td><strong>FAIR</strong></td><td>Factor Analysis of Information Risk &mdash; uma metodologia quantitativa de análise de risco</td></tr>
        <tr><td><strong>FairScore</strong></td><td>A pontuação geral de maturidade calculada a partir das respostas de avaliação. Na tela, aparece como <strong>CSF Maturity Score</strong></td></tr>
        <tr><td><strong>Finding</strong></td><td>Um problema descoberto durante uma auditoria (não conformidade, observação, oportunidade ou ponto forte)</td></tr>
        <tr><td><strong>Framework</strong></td><td>Um padrão de conformidade como SOC 2, ISO 27001, PCI DSS, etc.</td></tr>
        <tr><td><strong>Lacuna (CCPA)</strong></td><td>Uma resposta em um questionário de fornecedor que não atende ao requisito, listada com sua referência legal e gravidade</td></tr>
        <tr><td><strong>GRC</strong></td><td>Governança, Risco e Conformidade</td></tr>
        <tr><td><strong>Grip</strong></td><td>Grip Security &mdash; um serviço que descobre aplicativos SaaS em uso; pode alimentar a lista de Shadow SaaS (veja <a href="#shadow-saas-grip">Integração Grip Shadow SaaS</a>)</td></tr>
        <tr><td><strong>Hero</strong></td><td>HERO Security &mdash; um serviço alternativo de descoberta de Shadow SaaS que pode alimentar a lista de Shadow SaaS (mutuamente exclusivo com Grip; veja <a href="#shadow-saas-hero">Integração Hero Shadow SaaS</a>)</td></tr>
        <tr><td><strong>HIPAA</strong></td><td>Health Insurance Portability and Accountability Act &mdash; lei de proteção de dados de saúde dos EUA</td></tr>
        <tr><td><strong>ISO 27001</strong></td><td>Padrão internacional para sistemas de gestão de segurança da informação</td></tr>
        <tr><td><strong>Classificação de Maturidade</strong></td><td>Uma pontuação que indica o grau de maturidade de uma prática de segurança: de 1 (Inicial) a 4 (Gerenciado) por padrão, ou até 5 com um modelo de maturidade personalizado</td></tr>
        <tr><td><strong>Prazo de aviso prévio</strong></td><td>O último dia para informar a contraparte de que um contrato não será renovado</td></tr>
        <tr><td><strong>NIST 800-171</strong></td><td>Diretrizes NIST para proteção de Informações Não Classificadas Controladas (CUI)</td></tr>
        <tr><td><strong>PCI DSS</strong></td><td>Padrão de Segurança de Dados do Setor de Cartões de Pagamento</td></tr>
        <tr><td><strong>Playbook</strong></td><td>A posição do Jurídico sobre cada cláusula contratual: redação preferida, alternativa e limite inegociável</td></tr>
        <tr><td><strong>PII</strong></td><td>Personally Identifiable Information &mdash; Informações Pessoalmente Identificáveis (nomes, e-mails, endereços, etc.)</td></tr>
        <tr><td><strong>Integracao de Aquisicoes</strong></td><td>Confirmação (Sim/Não) de que um fornecedor foi cadastrado pelo seu processo de compras; obrigatória, junto com um VID válido, antes que um fornecedor possa ser submetido à revisão. (Alguns modelos mais antigos a chamam de "VSU Onboarded".)</td></tr>
        <tr><td><strong>Redline</strong></td><td>Uma cópia de um contrato que mostra cada alteração como uma alteração controlada</td></tr>
        <tr><td><strong>Requisito</strong></td><td>Uma cláusula ou um objetivo de controle específico dentro de um framework de conformidade</td></tr>
        <tr><td><strong>Runbook</strong></td><td>Uma lista de verificação na página de um contrato para um tema especial, como a CCPA</td></tr>
        <tr><td><strong>SaaS</strong></td><td>Software as a Service &mdash; aplicativos em nuvem acessados pela web</td></tr>
        <tr><td><strong>Shadow SaaS</strong></td><td>Aplicativos SaaS usados na organização que nunca foram formalmente aprovados ou avaliados</td></tr>
        <tr><td><strong>Signatário autorizado</strong></td><td>Uma pessoa que assina contratos pela empresa dentro do aplicativo</td></tr>
        <tr><td><strong>SOC 2</strong></td><td>Service Organization Control Type 2 &mdash; critérios de serviços de confiança para organizações de serviço</td></tr>
        <tr><td><strong>SPII</strong></td><td>PII Sensível (CPFs, dados financeiros, registros de saúde)</td></tr>
        <tr><td><strong>SRS</strong></td><td>Security Risk Scorecard &mdash; a classificação/nota de segurança externa da plataforma para um fornecedor</td></tr>
        <tr><td><strong>SSC (SecurityScorecard)</strong></td><td>Uma nota de segurança em letra de terceiros (A&ndash;F) exibida para aplicativos e fornecedores descobertos pelo Grip quando o Grip está conectado</td></tr>
        <tr><td><strong>Subprocessor</strong></td><td>O próprio fornecedor a jusante de um fornecedor; o mesmo subprocessador compartilhado por vários dos seus fornecedores indica concentração da cadeia de suprimentos (veja <a href="#tprm-fourth-party">Risco de 4ª Parte</a>)</td></tr>
        <tr><td><strong>Tier</strong></td><td>O quanto um fornecedor é crítico para você, definido durante a revisão cibernética: Tier 1 Critical (repontuado mensalmente), Tier 2 Standard (repontuado a cada 90 dias) ou Tier 3 Low Priority (repontuado anualmente)</td></tr><tr><td><strong>TPRM</strong></td><td>Third Party Risk Management (Gestão de Risco de Terceiros)</td></tr>
        <tr><td><strong>Unified Question</strong></td><td>Uma única pergunta de segurança que mapeia para requisitos em múltiplos frameworks</td></tr>
        <tr><td><strong>VID</strong></td><td>Vendor ID &mdash; um identificador de 4&ndash;8 dígitos atribuído a um fornecedor pelo seu sistema de compras</td></tr>
        <tr><td><strong>VSU</strong></td><td>A função de configuração de compras/fornecedor; "onboarded at VSU" significa que o fornecedor concluiu a Integração de Compras</td></tr>
        <tr><td><strong>Zscaler</strong></td><td>Um serviço de segurança web que pode bloquear domínios de sites; integrado para que aplicativos não autorizados possam ser bloqueados ao negar (veja <a href="#zscaler">Bloqueio Zscaler</a>)</td></tr>
    </table>
</div>


                </div><!-- /.doc-body -->

                <!-- Sticky right-side TOC (screen only) -->
                <nav class="doc-sidebar-toc" id="sidebarToc">
                    <h4>Primeiros Passos</h4>
                    <a href="#overview">Visão Geral da Plataforma</a>
                    <a href="#navigation">Navegando pela Barra Lateral</a>
                    <a href="#roles">Funções de Usuário &amp; Permissões</a>
                    <a href="#first-login">Seu Primeiro Login</a>
                    <a href="#whats-new">Novidades na 3.1.0</a>
                    <a href="#language">Alterando Seu Idioma</a>
                    <a href="#dashboard-modules">Seu Perfil e Painel</a>
                    <a href="#question-types">Tipos de Pergunta Telefone &amp; VAT</a>

                    <h4>GRC — Início Rápido</h4>
                    <a href="#grc-overview">O Que é GRC?</a>
                    <a href="#grc-getting-started">Primeiros Passos</a>
                    <a href="#grc-step1">Etapa 1: Criar Avaliação</a>
                    <a href="#grc-step2">Etapa 2: Responder Perguntas</a>
                    <a href="#grc-step3">Etapa 3: Fazer Upload de Evidências</a>
                    <a href="#grc-step4">Etapa 4: Ver Pontuações</a>
                    <a href="#grc-step5">Etapa 5: Gerar Relatório</a>

                    <h4>GRC — Recursos</h4>
                    <a href="#grc-fairscore">Pontuação de Maturidade CSF</a>
                    <a href="#grc-gaps">Análise de Lacunas</a>
                    <a href="#grc-frameworks">Frameworks</a>
                    <a href="#grc-controls">Controles Internos</a>
                    <a href="#grc-crosswalk">Crosswalk de Frameworks</a>
                    <a href="#grc-evidence">Biblioteca de Evidências</a>
                    <a href="#grc-policies">Gestão de Políticas</a>
                    <a href="#grc-audits">Auditorias &amp; Constatações</a>
                    <a href="#grc-risks">Registro de Riscos</a>
                    <a href="#grc-monitors">Monitores Contínuos</a>
                    <a href="#grc-tasks">Caixa de Entrada de Tarefas</a>
                    <a href="#grc-dashboard">Painel GRC</a>

                    <h4>Módulo TPRM</h4>
                    <a href="#tprm-overview">O Que é TPRM?</a>
                    <a href="#tprm-add-vendor">Adicionando um Fornecedor</a>
                    <a href="#tprm-lifecycle">Ciclo de Vida do Fornecedor</a>
                    <a href="#assessment-respondent">Respondente da avaliação</a>
                    <a href="#assessment-stakeholder-copy">Enviar avaliação às partes interessadas</a>
                    <a href="#tprm-assessments">Avaliações de Fornecedores</a>
                    <a href="#assessment-forms">Formulários de Avaliação &amp; IA</a>
                    <a href="#tprm-action-plan">Plano de Ação do Fornecedor</a>
                    <a href="#alternate-stakeholders">Partes interessadas alternativas</a>
                    <a href="#tprm-srs">Pontuação SRS</a>
                    <a href="#tprm-fair">Análise FAIR</a>
                    <a href="#tprm-fourth-party">Risco de 4ª Parte</a>
                    <a href="#tprm-shadow-saas">Shadow SaaS</a>
                    <a href="#shadow-saas-requests">Solicitações Shadow SaaS</a>
                    <a href="#shadow-saas-privacy-alerts">Alertas de privacidade Shadow SaaS</a>

                    <h4>Integração &amp; Compras</h4>
                    <a href="#onboarding-workflow">Integração de Fornecedor</a>
                    <a href="#custom-onboarding">Campos de Integração Personalizados</a>
                    <a href="#ai-review">AI Review</a>
                    <a href="#procurement-cyber-status">Status Cibernético de Compras</a>
                    <a href="#shadow-saas-grip">Integração Grip Shadow SaaS</a>
                    <a href="#posture-management-role">Função de Gerenciamento de Postura (Grip)</a>
                    <a href="#shadow-saas-hero">Integração Hero Shadow SaaS</a>
                    <a href="#zscaler">Bloqueio Zscaler</a>
                    <a href="#breach-alerts">Alertas de Violação / Cibernéticos</a>

                    <h4>Jurídico: CCPA e Contratos</h4>
                    <a href="#legal-overview">A seção Jurídico</a>
                    <a href="#legal-ccpa">Fornecedores CCPA</a>
                    <a href="#legal-contracts">Contratos (CLM)</a>
                    <a href="#legal-clm-create">Criação e busca de contratos</a>
                    <a href="#legal-clm-ai">Playbook, IA e Runbooks</a>
                    <a href="#legal-clm-word">Word para a Web</a>
                    <a href="#legal-contract-portal">Link seguro</a>
                    <a href="#legal-nda">NDAs de autoatendimento</a>
                    <a href="#employee-ndas">Acordos de confidencialidade de funcionários</a>
                    <a href="#legal-clm-final-review">Revisão final</a>
                    <a href="#legal-clm-approval-rules">Regras de aprovação</a>
                    <a href="#legal-contract-signature">Assinatura eletrônica</a>
                    <a href="#legal-clm-signing-authorities">Signatários autorizados</a>
                    <a href="#legal-clm-docusign">Conector do DocuSign</a>
                    <a href="#legal-clm-acrobat-sign">Conector do Acrobat Sign</a>
                    <a href="#legal-clm-execution-evidence">Evidência de assinatura</a>
                    <a href="#legal-clm-renewals">Renovações e avisos</a>
                    <a href="#legal-clm-insurance">Certificados de seguro</a>
                    <a href="#legal-clm-terms">Condições vigentes</a>
                    <a href="#legal-clm-obligations">Obrigações depois da assinatura</a>
                    <a href="#legal-clm-credits">Créditos de serviço por interrupções</a>
                    <a href="#legal-clm-library">Modelos e cláusulas aprovadas</a>
                    <a href="#legal-clm-term-search">Pesquisar contratos por condição</a>
                    <a href="#legal-clm-access">Política de acesso a contratos</a>
                    <a href="#legal-clm-account-changes">Atribuições quando contas mudam</a>
                    <a href="#legal-clm-import">Importação de contratos</a>
                    <a href="#legal-clm-delete">Exclusão de um contrato</a>
                    <a href="#legal-clm-settings">Configurações de CLM</a>

                    <h4>Portal Admin</h4>
                    <a href="#admin-pages">Como se orientar</a>
                    <a href="#admin-general">Configurações Gerais</a>
                    <a href="#admin-branding">Identidade Visual &amp; Tema</a>
                    <a href="#admin-super-admin">Nível de super-administrador</a>
                    <a href="#admin-users">Gestão de Usuários</a>
                    <a href="#admin-acl-groups">Grupos ACL</a>
                    <a href="#admin-templates">Modelos de Avaliação</a>
                    <a href="#admin-risk-scoring">Pontuação de riscos e maturidade</a>
                    <a href="#workflow-rules">Regras de fluxo de trabalho</a>
                    <a href="#admin-ai-costs">Uso e custos de IA</a>
                    <a href="#admin-email">Configuração de E-mail</a>
                    <a href="#admin-saml">SAML / SSO</a>
                    <a href="#admin-ai">Integração de IA</a>
                    <a href="#admin-backup">Backups de Banco de Dados Grandes</a>
                    <a href="#admin-updates">Atualizando a Plataforma</a>

                    <h4>Ajuda &amp; Referência</h4>
                    <a href="#faq">Perguntas Frequentes</a>
                    <a href="#troubleshooting">Solução de Problemas</a>
                    <a href="#glossary">Glossário</a>
                </nav>

