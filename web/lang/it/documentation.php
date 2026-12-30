
                <!-- Print-only: Cover Page -->
                <div class="print-cover">
                    <img class="cover-logo" src="<?php echo e($logoUrl); ?>" alt="Logo">
                    <div class="cover-rule"></div>
                    <h1>Documentazione della Piattaforma</h1>
                    <div class="cover-edition">Governance, Risk &amp; Compliance &bull; Third Party Risk Management</div>
                    <div class="cover-version">Versione 3.1.0</div>
                    <div class="cover-rule-bottom"></div>
                    <div class="cover-meta">
                        <strong>Data:</strong> <?php echo date('F j, Y'); ?><br>
                        <strong>Classificazione:</strong> Solo per uso interno<br>
                        <strong>Preparato da:</strong> Team di Amministrazione GRC
                    </div>
                </div>

                <!-- Print-only: Introduction & Purpose -->
                <div class="print-intro">
                    <h2>Introduzione</h2>

                    <h3>Scopo</h3>
                    <p>Questo documento fornisce una documentazione completa per la Piattaforma Fair TPRM &amp; GRC. Funge sia da guida utente che da manuale di riferimento per tutto il personale coinvolto nella gestione del rischio di terze parti, nella governance, nella valutazione del rischio e nelle operazioni di conformità.</p>
                    <p>Il pubblico previsto include analisti GRC, responsabili della conformità, revisori, personale di sicurezza IT, team di approvvigionamento e amministratori di sistema. Che tu stia conducendo la tua prima valutazione di conformità o gestendo un programma di audit in corso, questa guida fornisce le istruzioni passo-passo di cui hai bisogno.</p>

                    <h3>Ambito</h3>
                    <p>Questa documentazione copre i seguenti moduli e funzionalità della piattaforma:</p>
                    <ul>
                        <li><strong>Modulo TPRM</strong>: onboarding di fornitori terzi, classificazione del rischio per livelli, valutazioni della sicurezza, analisi quantitativa del rischio (FAIR), punteggi di sicurezza esterni, avvisi di violazione, rischio di quarta parte e individuazione di Shadow SaaS</li>
                        <li><strong>Legale</strong>: determinazione dell'ambito di applicazione della privacy della California (CCPA) per i fornitori e gestione del ciclo di vita dei contratti (CLM), dalla prima bozza alla firma, al rinnovo e alla risoluzione</li>
                        <li><strong>Modulo GRC</strong>: valutazioni di conformità unificate su più framework (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, NIST 800-171), controlli interni, evidenze, policy, audit, registro dei rischi, monitoraggio continuo e punteggio di maturità</li>
                        <li><strong>Portale Admin</strong>: configurazione del sistema, utenti e gruppi, branding, email, single sign-on, integrazioni e IA</li>
                    </ul>

                    <h3>Come Utilizzare Questa Guida</h3>
                    <p>Questa guida segue l'indice dei contenuti. <strong>Per iniziare</strong> tratta la navigazione, i ruoli utente e il primo accesso. <strong>GRC</strong> illustra passo dopo passo una valutazione di conformità, dalla creazione al report. <strong>Modulo TPRM</strong> e <strong>Onboarding e approvvigionamento</strong> trattano la gestione del rischio dei fornitori. <strong>Legale</strong> tratta il CCPA e i contratti (CLM). <strong>Portale Admin</strong> tratta l'amministrazione del sistema.</p>
                    <p>Se sei nuovo sulla piattaforma, inizia con la sezione <em>Per Iniziare</em> e poi segui la Guida Rapida GRC in cinque passi. Ogni passo include istruzioni precise, clic dopo clic.</p>

                    <h3>Convenzioni del Documento</h3>
                    <p>In tutto questo documento vengono utilizzate le seguenti convenzioni:</p>
                    <ul>
                        <li><strong>Il testo in grassetto</strong> indica concetti importanti o enfasi</li>
                        <li><code>La formattazione del codice</code> indica valori che digiti o riferimenti generati dal sistema</li>
                        <li>Gli elenchi numerati indicano procedure sequenziali da seguire nell'ordine indicato</li>
                        <li>Le caselle di nota forniscono suggerimenti, avvertenze e contesto importante</li>
                    </ul>
                </div>

                <!-- Print-only: Table of Contents (populated by JS) -->
                <div class="print-toc">
                    <h2>Indice dei Contenuti</h2>
                    <div id="tocBody"></div>
                </div>

                <!-- Main content body -->
                <div class="doc-body">

                <h1>Documentazione della Piattaforma</h1>
                <p class="doc-subtitle">Fair TPRM &amp; GRC Platform &mdash; Version 3.1.0 &mdash; Ultimo aggiornamento: <?php echo date('F j, Y'); ?></p>

                <div style="margin-bottom:20px;">
                    <button class="btn-doc" id="printBtn">Scarica PDF</button>
                </div>

<!-- old doc-toc removed — print-toc above now serves as the on-screen TOC -->


<!-- ================================================================
     GETTING STARTED
     ================================================================ -->
<div class="doc-section" id="overview">
    <h2>Panoramica della Piattaforma</h2>
    <p>Questa piattaforma riunisce in un unico posto il rischio dei fornitori, i contratti e la conformità:</p>
    <ul>
        <li><strong>TPRM (Third Party Risk Management)</strong> &mdash; Monitora, valuta e assegna un punteggio ai tuoi fornitori e prestatori di servizi. Comprendi il rischio di sicurezza che ogni fornitore rappresenta per la tua organizzazione.</li>
        <li><strong>GRC (Governance, Risk &amp; Compliance)</strong> &mdash; Gestisci i framework di conformità (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls e altri), rispondi a un unico questionario unificato che copre tutti i framework contemporaneamente, monitora i controlli interni, carica prove, gestisci policy ed esegui audit.</li>
        <li><strong>Legale (CCPA e CLM)</strong>: due moduli facoltativi all'interno di TPRM. Il modulo CCPA individua i fornitori che trattano informazioni personali di residenti in California e tiene traccia delle loro lacune in materia di privacy. La gestione del ciclo di vita dei contratti (CLM) conserva contratti, versioni, approvazioni, firme e rinnovi. Un amministratore li attiva in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>. Vedi <a href="#legal-overview">La sezione Legale</a>.</li>
    </ul>
    <p>Gli amministratori hanno anche accesso al <strong>Portale Admin</strong> per la configurazione del sistema, la gestione degli utenti, le integrazioni e la manutenzione.</p>

    <div class="callout callout-success">
        <strong>Concetto Chiave &mdash; Una Valutazione, Molti Framework:</strong> Il modulo GRC utilizza un <em>questionario di valutazione unificato</em> con 173 domande su 15 domini di sicurezza. Quando rispondi a queste domande una sola volta, la piattaforma calcola automaticamente la percentuale di conformità rispetto a ogni framework supportato (SOC 2, ISO 27001, PCI DSS, ecc.) &mdash; nessun lavoro duplicato richiesto.
    </div>
</div>

<div class="doc-section" id="navigation">
    <h2>Navigazione nella Barra Laterale</h2>
    <p>La barra laterale sinistra è il tuo strumento di navigazione principale. È organizzata in moduli e sezioni espandibili:</p>
    <ol class="steps">
        <li>In alto si trovano il logo della tua azienda e un pulsante <span class="btn-label">Cerca</span>. Il pulsante apre la casella <strong>Vai a</strong>, che trova qualsiasi pagina o impostazione per nome. Puoi anche premere <code>/</code> o <code>Ctrl+K</code> da qualsiasi punto.</li>
        <li>Se firmi contratti per la tua azienda, segue <span class="menu-label">Firme in sospeso</span>, con il numero dei contratti in attesa della tua firma.</li>
        <li>Sotto si trovano due intestazioni di modulo comprimibili: <span class="menu-label">Modulo TPRM</span> e <span class="menu-label">Modulo GRC</span>. Fai clic su un'intestazione per espanderla o comprimerla. Il tuo browser ricorda quali moduli sono aperti.</li>
        <li>All'interno di ogni modulo si trovano <strong>sezioni</strong> comprimibili (per esempio "Stakeholder", "Legale" o "Conformità"). Fai clic sul titolo di una sezione per vedere i collegamenti al suo interno. Gli amministratori vedono un ingranaggio su alcuni titoli di sezione, che apre le impostazioni di quell'area.</li>
        <li>In fondo si trovano <span class="menu-label">Dashboard</span>, <span class="menu-label">Profilo</span>, <span class="menu-label">Documentazione</span> (questa pagina, solo amministratori) e <span class="menu-label">Amministrazione</span> (solo amministratori).</li>
    </ol>
    <p>Vedi solo le pagine consentite dai tuoi gruppi, quindi la tua barra laterale può essere più corta delle tabelle seguenti.</p>

    <h3>Struttura della barra laterale del Modulo TPRM</h3>
    <table class="doc-table">
        <tr><th>Sezione</th><th>Pagine al suo interno</th><th>Cosa contiene</th></tr>
        <tr><td><strong>Violazioni / Avvisi Cyber</strong></td><td>Avvisi di Violazione</td><td>Segnali di violazioni e minacce relativi ai tuoi fornitori</td></tr>
        <tr><td><strong>Stakeholder</strong></td><td>Onboarding Fornitori, Nuova richiesta</td><td>L'elenco dei fornitori e il modulo per un nuovo fornitore</td></tr>
        <tr><td><strong>Revisioni Annuali</strong></td><td>Revisioni Fornitori</td><td>Fornitori la cui revisione annuale è in scadenza, in ritardo o completata</td></tr>
        <tr><td><strong>Gestione dei Casi</strong></td><td>Casi Aperti, Assegnati a Me, Casi Chiusi, Contratti in Scadenza, Attività Cyber</td><td>Attività di follow-up sui fornitori, contratti prossimi alla scadenza e l'elenco delle attività del team cyber</td></tr>
        <tr><td><strong>Approvvigionamento</strong></td><td>Contratti, Stato Cyber</td><td>Documenti contrattuali archiviati con i fornitori e stato di avanzamento di ogni revisione cyber</td></tr>
        <tr><td><strong>Legale</strong></td><td>Contratti (CLM), Dashboard contratti, Fornitori CCPA</td><td>Visibile solo quando un amministratore ha attivato i moduli. Vedi <a href="#legal-overview">La sezione Legale</a></td></tr>
        <tr><td><strong>Moduli</strong></td><td>Analisi FAIR, Punteggio SRS, Rischio di Quarte Parti, Ricerca CVE, Subincaricati, Shadow SaaS</td><td>Analisi del rischio, valutazioni di sicurezza, rischio della catena di fornitura e applicazioni SaaS individuate. Quando Grip è connesso compaiono altre pagine Shadow SaaS</td></tr>
        <tr><td><strong>Valutazioni Fornitori</strong></td><td>Tutte le Valutazioni, In attesa, In corso</td><td>I questionari inviati ai fornitori</td></tr>
    </table>
    <p>Un utente il cui unico gruppo è Stakeholder vede un menu più breve: Dashboard, I Miei Fornitori, Attività Fornitori, Revisione Annuale Richiesta e Nuova richiesta.</p>

    <h3>Struttura della barra laterale del Modulo GRC</h3>
    <p>Quando espandi <span class="menu-label">Modulo GRC</span> compaiono queste sezioni:</p>
    <table class="doc-table">
        <tr><th>Sezione</th><th>Pagine al suo interno</th><th>Cosa contiene</th></tr>
        <tr><td><strong>Conformità</strong></td><td>Dashboard GRC, Framework, Controlli Interni, Correlazione Framework</td><td>Panoramica della postura di conformità, gestione dei framework, libreria dei controlli e mappatura tra framework</td></tr>
        <tr><td><strong>Evidenze e Monitoraggio</strong></td><td>Libreria delle Evidenze, Monitoraggi Continui</td><td>Carica e gestisci le evidenze di conformità; configura controlli di conformità automatizzati</td></tr>
        <tr><td><strong>Gestione delle Politiche</strong></td><td>Politiche</td><td>Crea, versiona, approva e pubblica le policy organizzative</td></tr>
        <tr><td><strong>Valutazione e Audit</strong></td><td>Punteggio di Maturità CSF, Questionario di Valutazione, Posta Attività, Audit, Registro dei Rischi, Lacune</td><td>Il questionario di valutazione unificato, le dashboard di maturità, gli audit con i relativi rilievi, i rischi e le lacune</td></tr>
    </table>
    <p>Per le pagine del Portale Admin, vedi <a href="#admin-pages">Orientarsi nel Portale Admin</a>.</p>
</div>

<div class="doc-section" id="roles">
    <h2>Ruoli Utente &amp; Permessi</h2>
    <p>Gli utenti sono assegnati a uno o più <strong>Gruppi ACL</strong> che determinano cosa possono vedere e fare. Un amministratore assegna i gruppi tramite <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti</span> &rarr; pulsante <span class="btn-label">Gruppi</span>.</p>
    <table class="doc-table">
        <tr><th>Gruppo</th><th>Cosa Puoi Fare</th></tr>
        <tr><td><strong>Administrator</strong></td><td>Tutti i moduli, le impostazioni admin e la gestione degli utenti. Alcune pagine sono riservate ai super amministratori, vedi <a href="#admin-super-admin">Livello di account Super Admin</a></td></tr>
        <tr><td><strong>Cyber TPRM</strong></td><td>Accesso completo al rischio dei fornitori: creare e modificare fornitori, eseguire valutazioni, analisi FAIR, punteggi. Legge e commenta i contratti. Nel Portale Admin: Regole di Workflow, Generatore di modelli e Riferimento campi</td></tr>
        <tr><td><strong>Cyber GRC</strong></td><td>Accesso completo al modulo GRC &mdash; gestire framework, eseguire valutazioni, caricare prove, gestire policy, eseguire audit, gestire rischi</td></tr>
        <tr><td><strong>GRC Contributors</strong></td><td>Accesso GRC limitato &mdash; completare le attività assegnate, fornire prove, rispondere alle domande di valutazione assegnate, e vedere i piani di rimediazione e i rischi assegnati a te</td></tr>
        <tr><td><strong>Auditor</strong></td><td><strong>Accesso in sola lettura</strong> a entrambi i moduli TPRM e GRC &mdash; può visualizzare tutto, scaricare prove e generare report, ma non può creare, modificare o eliminare. Nella pagina di un fornitore sono compresi documenti, valutazioni e gestione dei casi; ogni download viene registrato.</td></tr>
        <tr><td><strong>Procurement</strong></td><td>Creare e gestire le richieste di onboarding dei fornitori, caricare documenti dei fornitori, seguire la revisione cyber e presentare richieste di contratto per l'ufficio Legale</td></tr>
        <tr><td><strong>Legal</strong></td><td>Lo stesso accesso ai fornitori del gruppo Procurement, più i fornitori CCPA, l'invio delle valutazioni legali e la revisione delle relative lacune, la gestione dei contratti (CLM) la lettura dei dettagli FAIR e SRS di un fornitore per le negoziazioni e l'esecuzione di analisi FAIR dei fornitori (ognuno modifica solo le proprie)</td></tr>
        <tr><td><strong>Authorized Signers</strong></td><td>Solo mentre il CLM è attivo: firmare nell'app i contratti per conto dell'azienda quando l'ufficio Legale glieli assegna. Vedi <a href="#legal-clm-signing-authorities">Firmatari autorizzati</a></td></tr>
        <tr><td><strong>Stakeholder</strong></td><td>Visualizzare le proprie richieste di fornitori e rispondere alle attività assegnate. Nella pagina di un fornitore non hanno le schede Valutazioni, Rischi, Documenti e Subprocessor.</td></tr>
        <tr><td><strong>Posture Management</strong></td><td>Solo mentre Grip è connesso: vedere <strong>Gestione della postura</strong> e <strong>ITDR</strong> di Shadow SaaS per i tenant SaaS connessi concessi da un amministratore, e <strong>richiedere</strong> esenzioni per i relativi risultati. Vedi <a href="#posture-management-role">Ruolo Posture Management</a>.</td></tr>
    </table>

    <div class="callout callout-info">
        <strong>Per vedere il modulo GRC nella barra laterale:</strong> Devi essere nel gruppo <strong>Administrator</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong>. Se non vedi il Modulo GRC nella barra laterale, chiedi al tuo amministratore di aggiungerti a uno di questi gruppi. I GRC Contributors vedono un menu GRC più breve: casella delle attività, questionario di valutazione e registro dei rischi.
    </div>
</div>

<div class="doc-section" id="first-login">
    <h2>Il Tuo Primo Accesso</h2>
    <ol class="steps">
        <li>Apri il tuo browser web e naviga all'URL della piattaforma (es. <code>https://tprm.yourcompany.com</code>).</li>
        <li>Inserisci il tuo <span class="field-label">Nome utente</span> e la tua <span class="field-label">Password</span> forniti dall'amministratore.</li>
        <li>Se l'autenticazione a due fattori (TOTP) è abilitata per il tuo account, apri la tua app di autenticazione (Google Authenticator, Microsoft Authenticator, ecc.) e inserisci il codice a 6 cifre quando richiesto.</li>
        <li>Atterrerai sulla <strong>Dashboard</strong>. La barra superiore mostra "Benvenuto, [Il tuo nome]" con i collegamenti ad Admin (se sei un amministratore), Profilo e Logout.</li>
        <li>Guarda la barra laterale sinistra. Se sei nel gruppo <strong>Administrator</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong>, vedrai <span class="menu-label">Modulo GRC</span> nella barra laterale. Fai clic per espandere la navigazione GRC. Anche i GRC Contributors lo vedono, con un elenco di pagine più breve.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/dashboard.png" alt="The platform dashboard after logging in" loading="lazy">
        <figcaption><strong>La Dashboard.</strong> Dopo aver effettuato l'accesso arrivi qui. La barra superiore (in alto a destra) contiene <strong>Profilo</strong> e <strong>Logout</strong>, più <strong>Admin</strong> se sei un amministratore. La barra laterale sinistra è il menu principale e le schede mostrano i moduli che i tuoi gruppi possono aprire.</figcaption>
    </figure>
</div>


<!-- ================================================================
     NOVITÀ NELLA VERSIONE 3.1.0
     ================================================================ -->
<div class="doc-section" id="whats-new">
    <h2>Novità nella versione 3.1.0</h2>
    <p>La versione 3.1.0 porta la piattaforma su un nuovo sistema operativo e un nuovo server di database ed estende la <strong>gestione dei contratti (CLM)</strong>. Ogni voce rimanda alla spiegazione completa in questa guida.</p>
    <table class="doc-table">
        <tr><th>Nuova funzionalità</th><th>Cosa fa</th><th>A chi è destinata</th></tr>
        <tr><td><strong><a href="#admin-updates">Ubuntu 26.04 LTS e MariaDB 11.8</a></strong></td><td>Un nuovo sistema operativo e un nuovo server di database. Esegui l'aggiornamento sull'host e fai prima un backup: l'aggiornamento del database non può essere annullato.</td><td>Amministratori</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Politica di accesso ai contratti</a></strong></td><td>Un'unica politica decide chi legge, esamina e gestisce i contratti: Small team o Enterprise, contratti riservati con un elenco di accesso nominativo, e accesso eccezionale con una motivazione e la revisione di una seconda persona.</td><td>Legale, Admin</td></tr>
        <tr><td><strong><a href="#legal-clm-account-changes">Compiti sui contratti quando un account cambia</a></strong></td><td>Quando una persona viene disattivata, eliminata o perde un ruolo, le sue approvazioni, le sue responsabilità e le sue firme vanno in una coda per il Legale; nulla viene riassegnato automaticamente.</td><td>Legale, Admin</td></tr>
        <tr><td><strong><a href="#legal-clm-approval-rules">Regole e passaggi di approvazione</a></strong></td><td>Regole per tipo e valore del contratto indicano chi deve approvare, in un massimo di cinque passaggi ordinati, prima che una versione venga bloccata o inviata per la firma.</td><td>Legale</td></tr>
        <tr><td><strong><a href="#legal-clm-execution-evidence">Prove di firma e correzioni</a></strong></td><td>Registra una copia firmata ritrovata in seguito, correggi i dati della firma con una motivazione, oppure annulla una registrazione errata con la conferma di una seconda persona.</td><td>Legale</td></tr>
        <tr><td><strong><a href="#legal-clm-docusign">Connettore DocuSign</a></strong></td><td>Invia la versione bloccata tramite il tuo account DocuSign; il PDF completato viene scaricato, controllato e archiviato, e il contratto diventa Firmato.</td><td>Legale, Admin</td></tr>
        <tr><td><strong><a href="#legal-clm-acrobat-sign">Connettore Adobe Acrobat Sign</a></strong></td><td>Invia la versione bloccata tramite il tuo account Acrobat Sign; la copia firmata e il relativo report di audit tornano nel contratto.</td><td>Ufficio Legale, amministratori</td></tr>
        <tr><td><strong><a href="#legal-clm-import">Importa contratti firmati</a></strong></td><td>Trasferisci i contratti firmati da un altro sistema con un file ZIP o CSV, controlla un'anteprima e poi attivali.</td><td>Ufficio Legale, amministratori</td></tr>
        <tr><td><strong><a href="#legal-clm-terms">Condizioni vigenti</a></strong></td><td>Vedi quale clausola di quale accordo regola un contratto in un giorno scelto, con il passaggio citato.</td><td>Ufficio Legale, Approvvigionamento</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Accesso temporaneo in lettura</a></strong></td><td>Consenti a una sola persona di leggere un solo contratto fino a una data, al massimo a 30 giorni di distanza.</td><td>Ufficio Legale, Approvvigionamento, amministratori</td></tr>
        <tr><td><strong><a href="#legal-clm-delete">Eliminazione di un contratto</a></strong></td><td>Devono essere d'accordo due persone e viene conservata una registrazione dell'eliminazione.</td><td>Ufficio Legale, amministratori</td></tr>
        <tr><td><strong><a href="#admin-users">Utenti cessati</a></strong></td><td>Quando una persona viene rimossa, tutto ciò di cui era responsabile viene elencato e può essere assegnato a un'altra persona.</td><td>Amministratori</td></tr>
    </table>

    <h3>Aggiunto nelle versioni 2.6.2 e 3.0.1</h3>
    <table class="doc-table">
        <tr><th>Nuova funzionalità</th><th>Cosa fa</th><th>A chi è destinata</th></tr>
        <tr><td><strong><a href="#legal-ccpa">Fornitori CCPA</a></strong></td><td>Individua i fornitori nell'ambito del California Consumer Privacy Act, invia il questionario CCPA e tieni traccia delle lacune.</td><td>Ufficio Legale, Cyber TPRM, amministratori</td></tr>
        <tr><td><strong><a href="#legal-contracts">Contratti (CLM)</a></strong></td><td>Stati del contratto da Acquisizione a Firmato, ogni versione conservata esattamente, confronti Word con revisioni, rilevamento delle modifiche fatte senza rilevamento modifiche, approvazione o contestazione delle modifiche della controparte, commenti interni, revisione IA facoltativa e un registro a prova di manomissione.</td><td>Legale, Procurement</td></tr>
        <tr><td><strong><a href="#legal-contract-portal">Link sicuro per la controparte</a></strong></td><td>Condividi una versione del contratto tramite un link a scadenza protetto da un codice inviato via email; la controparte scarica, carica la sua risposta, ti scrive o conferma di essere d'accordo.</td><td>Legale</td></tr>
        <tr><td><strong><a href="#legal-contract-signature">Firma elettronica</a></strong></td><td>Invia la versione bloccata per la firma: codice via email, consenso, apertura del PDF, nome digitato; viene aggiunto un certificato di completamento e il PDF viene sigillato, con una marca temporale attendibile facoltativa.</td><td>Legale</td></tr>
        <tr><td><strong><a href="#admin-super-admin">Livello account Super-Admin</a></strong></td><td>Solo i Super Admin possono creare, modificare o eliminare altri account amministratore.</td><td>Super Admin</td></tr>
        <tr><td><strong><a href="#legal-clm-renewals">Rinnovi e comunicazioni</a></strong></td><td>Termini di preavviso, decisioni di rinnovo, avvisi via email, lettere di comunicazione e prova dell'invio di una comunicazione.</td><td>Ufficio Legale, Approvvigionamento</td></tr>
        <tr><td><strong><a href="#legal-clm-ai">Playbook, revisione con IA e runbook</a></strong></td><td>Controlla un contratto rispetto alle posizioni dell'ufficio Legale, fai domande su di esso e aggiungi le tutele mancanti come revisioni tracciate.</td><td>Ufficio Legale</td></tr>
        <tr><td><strong><a href="#legal-clm-insurance">Certificati di assicurazione</a></strong></td><td>Chiedi ai fornitori il loro certificato e confrontalo con la copertura richiesta dal contratto.</td><td>Ufficio Legale</td></tr>
        <tr><td><strong><a href="#tprm-srs">Altre fonti di valutazione della sicurezza</a></strong></td><td>Bitsight, SecurityScorecard e Black Kite possono fornire i punteggi dei fornitori.</td><td>Amministratori</td></tr>
        <tr><td><strong><a href="#navigation">Casella di ricerca e pagina principale delle impostazioni</a></strong></td><td>Premi <code>/</code> o <code>Ctrl+K</code> per trovare qualsiasi pagina. Le impostazioni admin sono raggruppate per area.</td><td>Tutti</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Modalità scura</a></strong></td><td>Chiaro, scuro o come il dispositivo.</td><td>Tutti</td></tr>
        <tr><td><strong><a href="#language">Impostazioni lingua</a></strong></td><td>Usa la piattaforma in 8 lingue. Ogni persona sceglie la propria lingua; gli admin scelgono quali lingue sono disponibili.</td><td>Tutti</td></tr>
        <tr><td><strong><a href="#onboarding-workflow">Onboarding Procurement &amp; ID Fornitore</a></strong></td><td>Il pulsante Invia per Revisione di un fornitore richiede l'onboarding procurement su Sì e un ID Fornitore (VID) valido. Una richiesta inviata con il modulo di onboarding non richiede nessuno dei due.</td><td>Procurement, Stakeholder</td></tr>
        <tr><td><strong><a href="#ai-review">Revisione AI per i fornitori</a></strong></td><td>Uno stato di revisione dedicato per i fornitori i cui servizi utilizzano AI, oltre a un'azione "Forza Revisione AI".</td><td>Cyber TPRM, Admin</td></tr>
        <tr><td><strong><a href="#procurement-cyber-status">Stato Cyber Procurement</a></strong></td><td>Una pagina live che mostra i fornitori in revisione, con uno storico degli aggiornamenti che il team cyber condivide con il procurement, più un digest email settimanale.</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-grip">Integrazione Grip Shadow SaaS</a></strong></td><td>Scopri automaticamente le app SaaS utilizzate in tutta l'organizzazione e aggiungile all'elenco Shadow SaaS.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#posture-management-role">Ruolo Gestione della postura (Grip)</a></strong></td><td>Concedi a un utente la Gestione della postura e l'ITDR di Shadow SaaS solo per i tenant SaaS connessi scelti, con richieste di esenzione approvate da un amministratore.</td><td>Amministratori</td></tr>
        <tr><td><strong><a href="#shadow-saas-hero">Integrazione Hero Shadow SaaS</a></strong></td><td>Un provider Shadow SaaS alternativo: scopri fornitori e problemi di sicurezza da HERO Security e inseriscili nello stesso elenco Shadow SaaS. Grip e Hero si escludono a vicenda &mdash; usa uno o l'altro.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#zscaler">Blocco Zscaler</a></strong></td><td>Blocca il dominio web di un'app non autorizzata direttamente in Zscaler con un solo clic.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#admin-updates">Aggiornamenti in-app</a></strong></td><td>Controlla dal Portale Admin se nel tuo registro è presente una versione più recente e vedi i passaggi di aggiornamento.</td><td>Amministratori</td></tr>
        <tr><td><strong><a href="#question-types">Tipi di domanda Telefono &amp; VAT</a></strong></td><td>Nuovi tipi di campo per valutazione/onboarding: un numero di telefono con selettore prefisso internazionale &amp; bandiera (formattato automaticamente), e un numero di partita IVA UE con doppia immissione e validazione live gratuita rispetto al servizio ufficiale EU VIES.</td><td>Tutti</td></tr>
        <tr><td><strong><a href="#question-types">Miglioramenti ai dati fornitore &amp; ricerca</a></strong></td><td>Archivia un numero di partita IVA per ogni fornitore (mostrato nella pagina fornitore con un collegamento rapido "Aggiungi VAT"), trova i fornitori per numero di partita IVA nella ricerca rapida, e un banner di punteggio Procurement-Onboarding più chiaro.</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-backup">Backup di database di grandi dimensioni</a></strong></td><td>Il backup e il ripristino supportano ora database di diversi gigabyte e record molto grandi senza timeout.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#assessment-forms">Moduli di valutazione &amp; Compilazione automatica AI</a></strong></td><td>Scarica una valutazione come modulo PDF compilabile o cartella di lavoro Excel, reimporta un file completato e &mdash; con un provider AI &mdash; compila automaticamente le risposte dai certificati correnti del fornitore.</td><td>Cyber TPRM, Admin</td></tr>
        <tr><td><strong><a href="#tprm-action-plan">Piano d'Azione Fornitore</a></strong></td><td>Pianifica azioni di follow-up per un fornitore (contatto, invio valutazione, forzatura revisione annuale) con date di scadenza, responsabili, avvisi email e note di stato.</td><td>Cyber TPRM, Admin</td></tr>
        <tr><td><strong><a href="#custom-onboarding">Campi di onboarding personalizzati &amp; Dati Personalizzati</a></strong></td><td>Acquisisci campi extra, specifici dell'organizzazione, su un fornitore con visibilità per ruolo, modificali nella scheda Dati Personalizzati e leggili nell'esportazione CSV e nell'API.</td><td>Admin, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#breach-alerts">Avvisi di Violazione / Cyber</a></strong></td><td>Un feed di violazioni della catena di approvvigionamento (inclusi gli incidenti Grip) con un drill-down degli utenti interessati e conferma / falso positivo / eliminazione in blocco.</td><td>Cyber TPRM, Admin</td></tr>
        <tr><td><strong><a href="#admin-acl-groups">Gruppi di controllo accessi personalizzati</a></strong></td><td>Crea i tuoi gruppi ACL, clona i permessi da un gruppo esistente e imposta Lettura o Lettura/Scrittura per modulo. I gruppi predefiniti sono protetti.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#admin-templates">Generatore di Template di Valutazione</a></strong></td><td>Nuovi tipi di domanda (selezione multipla, telefono, VAT), istruzioni sui certificati definite dal template, gating dei campi per ruolo e template disattivati nascosti per impostazione predefinita.</td><td>Admin, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Punteggio rischio personalizzabile</a></strong></td><td>Rinomina le fasce di rischio, regola le soglie di punteggio, scegli colori personalizzati e rinomina tutti i cinque livelli di probabilità, cinque livelli di impatto e sette categorie di rischio per corrispondere alla tua matrice di rischio approvata.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Modelli di maturità configurabili (SSE-CMM / CMMI)</a></strong></td><td>Scegli una scala di maturità a 4 o 5 livelli, rinomina ogni livello e applica un preset SSE-CMM con un clic. La scala predefinita a 4 livelli rimane completamente invariata quando la funzionalità è disattivata.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#workflow-rules">Regole di Workflow</a></strong></td><td>Crea automaticamente valutazioni di follow-up quando un fornitore viene approvato o completa una valutazione, sempre o solo per una determinata risposta.</td><td>Amministratori, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#alternate-stakeholders">Stakeholder Alternativo</a></strong></td><td>Assegna uno stakeholder di backup a un fornitore. L'alternativo ha lo stesso accesso di visualizzazione e attività del primario, ma non può riassegnare stakeholder, trasferire il fornitore o gestire altri alternativi.</td><td>Cyber TPRM, Admin</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Selezione dei moduli del cruscotto</a></strong></td><td>Personalizza quali riquadri appaiono sul tuo cruscotto (fino a 10). Le modifiche sono per utente.</td><td>Tutti gli utenti</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Richieste Shadow SaaS</a></strong></td><td>Invia un'email alle persone che usano un'app non approvata, lascia che spieghino come la usano e poi approvala, inseriscila tramite onboarding o rifiutala.</td><td>Amministratori, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#assessment-respondent">Rispondente alla valutazione</a></strong></td><td>Imposta un destinatario predefinito del questionario per fornitore nella scheda Dati Personalizzati.</td><td>Cyber TPRM, Admin</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">Invio della valutazione allo stakeholder</a></strong></td><td>Se vuoi, invia allo stakeholder e agli stakeholder alternativi una copia dell'email della valutazione.</td><td>Cyber TPRM, amministratori</td></tr>
        <tr><td><strong><a href="#admin-ai-costs">Stimatore dei costi IA</a></strong></td><td>Tariffe di costo per piattaforma e un limite di spesa mensile che mette in pausa le funzionalit&agrave; IA quando raggiunto.</td><td>Admin</td></tr>
        <tr><td><strong><a href="#shadow-saas-privacy-alerts">Avvisi sulla privacy Shadow SaaS</a></strong></td><td>Avvisi email quando la valutazione del rischio per la privacy di un'app aumenta.</td><td>Admin</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>Come faccio a sapere quale versione sto usando?</strong> Gli amministratori possono andare in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Versione</span> per vedere la versione installata. Questa guida descrive la <strong>v3.1.0</strong>. Vedi <a href="#admin-updates">Aggiornamento della piattaforma</a>.
    </div>
</div>

<div class="doc-section" id="language">
    <h2>Cambiare la Lingua</h2>
    <p>L'interfaccia della piattaforma può essere visualizzata in <strong>8 lingue</strong>. Ogni persona sceglie la propria lingua &mdash; cambiarla influenza solo il <em>tuo</em> schermo, non quello degli altri. La tua scelta viene ricordata ogni volta che accedi.</p>

    <h3>Lingue disponibili</h3>
    <table class="doc-table">
        <tr><th>Lingua</th><th>Mostrata nel menu come</th></tr>
        <tr><td>Inglese</td><td>English</td></tr>
        <tr><td>Spagnolo</td><td>Espa&ntilde;ol (Spanish)</td></tr>
        <tr><td>Italiano</td><td>Italiano (Italian)</td></tr>
        <tr><td>Ucraino</td><td>&#1059;&#1082;&#1088;&#1072;&#1111;&#1085;&#1089;&#1100;&#1082;&#1072; (Ukrainian)</td></tr>
        <tr><td>Cinese (Semplificato)</td><td>&#20013;&#25991; (&#31616;&#20307;), Chinese (Simplified)</td></tr>
        <tr><td>Hindi</td><td>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368; (Hindi)</td></tr>
        <tr><td>Francese</td><td>Fran&ccedil;ais (French)</td></tr>
        <tr><td>Portoghese</td><td>Portugu&ecirc;s (Portuguese)</td></tr>
    </table>
    <p class="callout callout-info" style="margin-top:0;"><strong>Nell'elenco appariranno solo le lingue che il tuo amministratore ha attivato.</strong> L'inglese è sempre disponibile e non può essere disattivato.</p>

    <h3>Come cambiare la lingua (passo dopo passo)</h3>
    <ol class="steps">
        <li>Fai clic su <span class="menu-label">Profilo</span> nell'angolo in alto a destra di qualsiasi pagina.</li>
        <li>Nella pagina Profilo, scorri verso il basso fino alla scheda <span class="field-label">Preferenza Lingua</span>.</li>
        <li>Fai clic sul menu a discesa <span class="field-label">Lingua</span> e scegli la tua lingua. Per tornare alla lingua impostata dall'amministratore per tutti, scegli <strong>Impostazione predefinita di sistema</strong>.</li>
        <li>Fai clic su <span class="btn-label">Aggiorna Lingua</span>. La pagina si ricarica e i menu, i pulsanti e le etichette appaiono ora nella lingua scelta.</li>
    </ol>
    <figure class="doc-figure narrow">
        <img src="app/docs/profile-language-card.png" alt="Language Preference card on the Profile page" loading="lazy">
        <figcaption><strong>Profilo &rarr; Preferenza Lingua.</strong> Scegli una lingua e fai clic su <strong>Aggiorna Lingua</strong>. Scegliendo <em>Impostazione predefinita di sistema</em> rimuovi la tua preferenza personale.</figcaption>
    </figure>

    <h3>Per gli amministratori: scegliere quali lingue sono disponibili</h3>
    <p>Gli amministratori decidono la <strong>lingua predefinita</strong> (usata per i nuovi utenti e per la pagina di accesso prima che qualcuno effettui il login) e quali lingue tutti sono autorizzati a scegliere.</p>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Generale</span>.</li>
        <li>Trova il menu a discesa <span class="field-label">Lingua Predefinita</span> e scegli il valore predefinito per tutta l'organizzazione.</li>
        <li>Sotto <span class="field-label">Lingue Abilitate</span>, seleziona le lingue che vuoi rendere disponibili. (L'inglese è sempre selezionato e non può essere disabilitato.)</li>
        <li>Fai clic su <span class="btn-label">Salva Configurazione</span>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-general-language.png" alt="Default Language and Enabled Languages settings in Admin General" loading="lazy">
        <figcaption><strong>Admin &rarr; Generale.</strong> Imposta la <strong>Lingua Predefinita</strong> e seleziona le <strong>Lingue Abilitate</strong> tra cui gli utenti possono scegliere.</figcaption>
    </figure>

    <div class="callout callout-warning">
        <strong>Da sapere:</strong> L'interfaccia è tradotta ovunque esista una traduzione per la tua lingua; una stringa non ancora tradotta ricade sull'inglese, quindi potresti ancora vedere qualche etichetta occasionale in inglese. I contenuti che tu o i tuoi fornitori digitate (nomi dei fornitori, note, nomi dei file caricati, risposte a testo libero) vengono sempre mostrati esattamente come immessi. Le <em>domande</em> delle valutazioni dei fornitori possono essere tradotte automaticamente per la visualizzazione quando è configurato un provider AI (vedi <a href="#admin-ai">Integrazione AI</a>); senza di esso rimangono nella lingua in cui sono state scritte. I valori delle risposte memorizzate rimangono sempre in inglese in modo che il punteggio e i report rimangano coerenti tra le lingue.
    </div>
</div>

<div class="doc-section" id="dashboard-modules">
    <h2>Il tuo profilo: moduli dashboard e aspetto</h2>
    <p>Apri <span class="menu-label">Profilo</span> in fondo alla barra laterale o nella barra superiore. Le modifiche effettuate lì riguardano solo il tuo account.</p>
    <h3>Moduli dashboard</h3>
    <p>Nel riquadro <span class="field-label">Moduli dashboard</span>, seleziona fino a 10 moduli per la tua dashboard e fai clic su <span class="btn-label">Salva moduli</span>. Sono elencati solo i moduli a cui hai accesso:</p>
    <ul>
        <li>Analisi del rischio FAIR, Punteggio SRS</li>
        <li>Onboarding Fornitori, Valutazioni Fornitori, Revisioni Annuali, Contratti, Attività Cyber</li>
        <li>Conformità GRC</li>
        <li>Gestione della postura (solo quando Grip è connesso)</li>
        <li>Amministrazione di sistema (amministratori)</li>
    </ul>
    <h3>Chiaro o scuro</h3>
    <p>Nel riquadro <span class="field-label">Aspetto</span> scegli <span class="field-label">Come il sistema</span> (impostazione predefinita, segue il dispositivo), <span class="field-label">Chiaro</span> o <span class="field-label">Scuro</span>, quindi fai clic su <span class="btn-label">Salva aspetto</span>.</p>
    <h3>Foto del profilo</h3>
    <p>Nel riquadro <span class="field-label">Foto del profilo</span> puoi aggiungere un'immagine JPEG, PNG o WebP fino a 10 MB. Viene ritagliata in un piccolo quadrato, i dati nascosti nella foto, come il luogo, vengono rimossi e chi ha effettuato l'accesso la vede come un cerchio accanto al tuo nome. Puoi rimuoverla in qualsiasi momento.</p>
</div>


<!-- ================================================================
     PHONE & VAT QUESTION TYPES + VENDOR DATA IMPROVEMENTS
     ================================================================ -->
<div class="doc-section" id="question-types">
    <h2>Tipi di Domanda Telefono &amp; VAT</h2>
    <p>Il <strong>Generatore di modelli</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Generatore di modelli</span>) dispone di due tipi di domanda che raccolgono i dati di contatto e fiscali in un formato pulito e coerente. Possono essere usati in qualsiasi modello di valutazione o di onboarding e, come le altre domande, possono essere associati a un campo del fornitore, in modo che la risposta confluisca nella scheda del fornitore.</p>

    <h3>Telefono</h3>
    <p>Il tipo <strong>Telefono</strong> mostra un selettore del paese con una bandiera e il prefisso internazionale accanto alla casella del numero. Gli Stati Uniti sono elencati per primi; tutti gli altri paesi seguono in ordine alfabetico. Qualunque formato la persona digiti &mdash; <code>314-444-5544</code>, <code>(314)&nbsp;444-5544</code> o <code>3144445544</code> &mdash; il numero viene memorizzato in un unico formato internazionale uniforme (ad esempio, selezionando la bandiera degli Stati Uniti e digitando <code>3144445544</code> si memorizza <code>+13144445544</code>). Il modulo predefinito di Richiesta di Onboarding Fornitore utilizza ora questo tipo per il numero di telefono del contatto principale, e anche il campo telefono dell'<strong>attestazione</strong> della valutazione lo utilizza.</p>

    <h3>VAT (numero di partita IVA UE)</h3>
    <p>Il tipo <strong>VAT</strong> è per i numeri di partita IVA europei. Per proteggersi dagli errori di battitura deve essere <strong>inserito due volte</strong>, e le due voci devono corrispondere prima di essere salvate. Il numero viene memorizzato in una forma coerente (maiuscolo, senza spazi o punteggiatura &mdash; ad esempio <code>DE123456789</code>).</p>
    <ul>
        <li><strong>Validazione live gratuita.</strong> Quando finisci di digitare, la piattaforma verifica il numero rispetto al servizio ufficiale <strong>EU VIES</strong> (il Sistema di Scambio di Informazioni IVA della Commissione Europea). VIES è gratuito, non richiede account e riflette il registro live di ogni stato membro.</li>
        <li><strong>Consultivo, mai bloccante.</strong> Se VIES non riesce a confermare il numero, viene comunque salvato &mdash; un avviso ti chiede semplicemente di verificarlo di nuovo. Se VIES è momentaneamente lento o il registro di un paese è temporaneamente non disponibile, il numero viene salvato e ti viene detto di verificarlo in seguito.</li>
        <li><strong>Dettagli su richiesta.</strong> Quando VIES conferma un numero, accanto ad esso appare un pulsante informazioni (&#9432;). Facendo clic su di esso si apre un pannello che mostra la ragione sociale e l'indirizzo restituiti da VIES.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Mappatura del VAT al record fornitore.</strong> È disponibile un campo dedicato <code>vat_number</code>, quindi una domanda VAT mappata ad esso memorizza il valore nel fornitore. Quando scegli il tipo di domanda VAT nel Generatore di Template, questa mappatura viene selezionata automaticamente per te.
    </div>

    <h3>VAT nella pagina fornitore</h3>
    <p>Il numero di partita IVA del fornitore è mostrato nella scheda <strong>Informazioni Fornitore</strong> nella pagina del fornitore (intitolata Dashboard del fornitore). Se nessun VAT è registrato, appare un pulsante <strong>&ldquo;+ Aggiungi VAT&rdquo;</strong> che passa direttamente in modalità di modifica con il campo VAT focalizzato.</p>

    <h3>Trovare fornitori per numero di partita IVA</h3>
    <p>La casella di <strong>ricerca rapida</strong> in alto a destra della piattaforma ora trova corrispondenze anche sul numero di partita IVA, oltre al nome del fornitore, al dominio e allo stakeholder. Le corrispondenze dirette sul nome, dominio o numero di partita IVA del fornitore vengono sempre mostrate per prime.</p>

    <h2>Banner di punteggio Onboarding Procurement</h2>
    <p>Quando lo stato di <strong>Onboarding Procurement</strong> di un fornitore è impostato su <strong>No</strong>, un banner ora chiarisce che <em>il punteggio automatico del fornitore è disabilitato finché il fornitore non completa l'Onboarding Procurement</em>. Appare sia nella pagina del fornitore che sotto la corrispondente domanda di valutazione, e si aggiorna immediatamente al cambiare della risposta.</p>

    <h2>Invio di una valutazione: prima si verificano i campi obbligatori</h2>
    <p>Quando un fornitore fa clic su <strong>Invia</strong> in una valutazione, la piattaforma ora verifica che ogni domanda obbligatoria abbia una risposta <em>prima</em> di richiedere i dettagli di attestazione dell'autore. In precedenza, una risposta mancante veniva segnalata solo dopo che l'attestazione era stata compilata, costringendo a reinserirla.</p>
</div>


<!-- ================================================================
     GRC MODULE - COMPREHENSIVE DOCUMENTATION
     ================================================================ -->
<div class="doc-section" id="grc-overview">
    <h2>Modulo GRC: Cos'è Governance, Risk &amp; Compliance?</h2>
    <p><strong>GRC</strong> sta per <strong>Governance, Risk e Compliance</strong>. È la pratica di assicurarsi che la tua organizzazione soddisfi i requisiti normativi, segua le migliori pratiche di sicurezza, gestisca i rischi e possa dimostrare la conformità ad auditor e autorità di regolamentazione.</p>

    <p>Il modulo GRC ti aiuta a:</p>
    <ul>
        <li><strong>Valutare la maturità della sicurezza</strong> usando un singolo questionario unificato che mappa contemporaneamente più framework di conformità</li>
        <li><strong>Monitorare la conformità</strong> rispetto a SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls e altro</li>
        <li><strong>Gestire i controlli interni</strong> &mdash; documentare le misure di sicurezza implementate dalla tua organizzazione</li>
        <li><strong>Raccogliere e archiviare prove</strong> &mdash; caricare screenshot, esportazioni di configurazione, documenti di policy e certificati che provano la conformità</li>
        <li><strong>Gestire le policy</strong> &mdash; creare, versionare, approvare e pubblicare le policy di sicurezza organizzative</li>
        <li><strong>Eseguire audit</strong> &mdash; pianificare audit, registrare riscontri, assegnare rimedi e monitorare la chiusura</li>
        <li><strong>Monitorare i rischi</strong> &mdash; mantenere un registro dei rischi con punteggio di probabilità/impatto e piani di trattamento</li>
        <li><strong>Monitorare continuamente</strong> &mdash; configurare controlli automatizzati che verificano i controlli di conformità in base a una pianificazione</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Concetto Importante &mdash; Domande Unificate:</strong> La piattaforma contiene <strong>173 domande di sicurezza unificate</strong> organizzate in <strong>15 domini di sicurezza</strong> (Governance, Identity &amp; Access Management, Sicurezza dei Dati, Sicurezza della Rete, ecc.). Ogni domanda è pre-mappata a requisiti specifici in più framework di conformità. Quando rispondi a una domanda una volta, la risposta si applica automaticamente a ogni framework a cui quella domanda è mappata. Questo elimina la necessità di rispondere alla stessa domanda separatamente per SOC 2, ISO 27001 e PCI DSS.
    </div>
</div>


<div class="doc-section" id="grc-getting-started">
    <h2>Per Iniziare con GRC &mdash; Guida Rapida</h2>
    <p>Se sei completamente nuovo al modulo GRC, segui questi passaggi nell'ordine indicato. Alla fine avrai una valutazione di conformità completata con punteggi su tutti i framework.</p>

    <div class="callout callout-info">
        <strong>Prerequisiti:</strong><br>
        &bull; Devi essere connesso come utente nel gruppo <strong>Administrator</strong> o <strong>Cyber GRC</strong><br>
        &bull; Devi poter vedere <span class="menu-label">Modulo GRC</span> nella barra laterale sinistra<br>
        &bull; Se non lo vedi, chiedi al tuo amministratore di assegnarti il gruppo Cyber GRC (Admin &rarr; Utenti &rarr; fai clic sul pulsante Gruppi accanto al tuo nome &rarr; seleziona "Cyber GRC" &rarr; Salva assegnazioni)
    </div>

    <p>Il flusso di lavoro raccomandato è:</p>
    <ol>
        <li><strong>Crea una Valutazione</strong> &mdash; Questo definisce l'ambito e lo scopo della tua revisione di conformità</li>
        <li><strong>Rispondi alle Domande</strong> &mdash; Lavora attraverso le 173 domande unificate, valutando il tuo livello di maturità per ciascuna</li>
        <li><strong>Carica le Prove</strong> &mdash; Allega documenti, screenshot e file che comprovano le tue risposte</li>
        <li><strong>Visualizza i Tuoi Punteggi</strong> &mdash; Controlla le tue percentuali di conformità nella pagina Framework</li>
        <li><strong>Genera Report</strong> &mdash; Crea report dettagliati di conformità per framework per gli auditor</li>
    </ol>
    <p>Ogni passaggio è spiegato in dettaglio di seguito.</p>
</div>


<div class="doc-section" id="grc-step1">
    <h2>Passo 1: Crea la Tua Prima Valutazione</h2>
    <p>Una <strong>Valutazione</strong> è una revisione di conformità della tua organizzazione. Rappresenta una valutazione in un determinato momento in cui rispondi a domande di sicurezza, registri valutazioni di maturità e raccogli prove. Pensala come una "istantanea della conformità".</p>

    <h3>Come Creare una Nuova Valutazione</h3>
    <ol class="steps">
        <li>Nella barra laterale sinistra, fai clic su <span class="menu-label">Modulo GRC</span> per espanderlo.</li>
        <li>Fai clic sulla sezione <span class="menu-label">Valutazione &amp; Audit</span> per espanderla.</li>
        <li>Fai clic su <span class="menu-label">Questionario di Valutazione</span>. Si apre la pagina principale della valutazione.</li>
        <li>In cima alla pagina, vedrai un pulsante <span class="btn-label">Nuova Valutazione</span>. Fai clic su di esso.</li>
        <li>Apparirà un modulo. Compila i seguenti campi:
            <ul>
                <li><span class="field-label">Titolo</span> &mdash; Dai alla tua valutazione un nome descrittivo. Esempio: <code>2026 Annual Security Assessment - ACME Corp</code></li>
                <li><span class="field-label">Descrizione</span> &mdash; Facoltativo. Una breve nota sullo scopo di questa valutazione.</li><li><span class="field-label">Tipo</span> &mdash; Seleziona il tipo di valutazione:
                    <ul>
                        <li><strong>Iniziale</strong> &mdash; La tua prima valutazione in assoluto (consigliata per i nuovi utenti)</li>
                        <li><strong>Periodica</strong> &mdash; Una valutazione ricorrente regolare (es. revisione annuale)</li>
                        <li><strong>Mirata</strong> &mdash; Una valutazione focalizzata su un'area specifica</li>
                        <li><strong>Pre-Audit</strong> &mdash; Preparazione prima di un audit formale</li>
                        <li><strong>Certificazione</strong> &mdash; Valutazione per scopi di certificazione (es. SOC 2 Type II)</li>
                    </ul>
                </li>
                <li><span class="field-label">Ambito</span> &mdash; Seleziona o descrivi l'ambito organizzativo. Definisce quale parte della tua organizzazione viene valutata (es. "Tutti i sistemi IT" o "Infrastruttura Cloud").</li>
                <li><span class="field-label">Auditor responsabile</span>: seleziona la persona che guida questa valutazione. Il menu a discesa mostra solo gli utenti dei gruppi Administrator o Cyber GRC. Un auditor principale il cui account è stato disattivato resta selezionato finché non ne scegli un altro.</li>
                <li><span class="field-label">Inizio pianificato</span> e <span class="field-label">Fine pianificata</span>: quando prevedi di iniziare e di terminare.</li>
            </ul>
        </li>
        <li>Fai clic su <span class="btn-label">Crea Valutazione</span>.</li>
        <li>La tua nuova valutazione viene creata con lo stato <span class="status-label">Bozza</span>. Puoi ora iniziare a rispondere alle domande.</li>
    </ol>

    <div class="example-box">
        <strong>Esempio:</strong> Stai conducendo la prima revisione annuale della sicurezza della tua organizzazione.<br><br>
        &bull; Titolo: <code>2026 Annual Security Assessment</code><br>
        &bull; Tipo: <code>Iniziale</code><br>
        &bull; Ambito: <code>Tutti i Sistemi IT Aziendali</code><br>
        &bull; Auditor Principale: <code>Jane Smith</code><br>
        &bull; Data di Inizio: <code>1 marzo 2026</code><br>
        &bull; Data di Fine: <code>30 aprile 2026</code>
    </div>

    <h3>Stati della Valutazione</h3>
    <table class="doc-table">
        <tr><th>Stato</th><th>Significato</th></tr>
        <tr><td><span class="status-label">Bozza</span></td><td>La valutazione è stata creata ma il lavoro non è ancora iniziato. Le domande possono essere risposte.</td></tr>
        <tr><td><span class="status-label">In Corso</span></td><td>Valutazione attiva &mdash; i membri del team stanno rispondendo alle domande e caricando prove.</td></tr>
        <tr><td><span class="status-label">In Revisione</span></td><td>Tutte le domande hanno una risposta &mdash; un auditor principale o un validatore sta esaminando le risposte.</td></tr>
        <tr><td><span class="status-label">Completata</span></td><td>La valutazione è terminata. Una valutazione completata non può essere eliminata.</td></tr>
        <tr><td><span class="status-label">Archiviata</span></td><td>Valutazione storica conservata per i registri. Non più attiva. Fai clic su <span class="btn-label">Rimuovi dall'archivio</span> per ripristinarla con lo stato che aveva prima.</td></tr>
    </table>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment.png" alt="Assessment list on the Assessment Questionnaire page" loading="lazy">
        <figcaption><strong>Modulo GRC &rarr; Questionario di Valutazione.</strong> Ogni valutazione è elencata con il suo riferimento, titolo, tipo, stato, auditor principale, punteggio CSF corrente e % di conformità, e data prevista. Usa <span class="btn-label">Nuova Valutazione</span> per avviarne una, o <span class="btn-label">Apri</span> per continuare a rispondere a una esistente. Le schede di stato nella parte superiore filtrano l'elenco.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step2">
    <h2>Passo 2: Rispondi alle Domande della Valutazione</h2>
    <p>Una volta creata una valutazione, devi rispondere alle 173 domande di sicurezza unificate. Ogni domanda appartiene a uno dei 15 domini di sicurezza.</p>

    <h3>I 15 Domini di Sicurezza</h3>
    <table class="doc-table">
        <tr><th>Codice</th><th>Nome del Dominio</th><th>Domande</th><th>Cosa Copre</th></tr>
        <tr><td><code>GOV</code></td><td>Governance &amp; Leadership</td><td>12</td><td>Leadership del programma di sicurezza, strategia, budget, reportistica al consiglio</td></tr>
        <tr><td><code>IAM</code></td><td>Identity &amp; Access Management</td><td>14</td><td>Account utente, autenticazione, controlli di accesso, accesso privilegiato</td></tr>
        <tr><td><code>DSP</code></td><td>Data Security &amp; Privacy</td><td>12</td><td>Classificazione dei dati, crittografia, privacy, prevenzione della perdita di dati</td></tr>
        <tr><td><code>EPS</code></td><td>Endpoint &amp; Platform Security</td><td>10</td><td>Laptop, server, dispositivi mobili, patch, EDR</td></tr>
        <tr><td><code>NET</code></td><td>Network Security</td><td>11</td><td>Firewall, segmentazione, VPN, sicurezza DNS, Wi-Fi</td></tr>
        <tr><td><code>APS</code></td><td>Application Security</td><td>10</td><td>Sviluppo sicuro, revisioni del codice, sicurezza API, WAF</td></tr>
        <tr><td><code>OPS</code></td><td>Security Operations</td><td>12</td><td>SIEM, logging, monitoraggio, scansione delle vulnerabilità, SOC</td></tr>
        <tr><td><code>INC</code></td><td>Incident Management</td><td>10</td><td>Piani di risposta agli incidenti, esercitazioni tabletop, notifica di violazione</td></tr>
        <tr><td><code>SCM</code></td><td>Supply Chain &amp; Third Party</td><td>10</td><td>Gestione dei fornitori, rischio della catena di approvvigionamento, contratti</td></tr>
        <tr><td><code>PHY</code></td><td>Physical &amp; Environmental</td><td>8</td><td>Data center, badge di accesso, CCTV, controlli ambientali</td></tr>
        <tr><td><code>HRS</code></td><td>Human Resources Security</td><td>10</td><td>Verifiche dei precedenti, formazione sulla sicurezza, procedure di cessazione</td></tr>
        <tr><td><code>BCP</code></td><td>Business Continuity</td><td>10</td><td>Backup, disaster recovery, test BCP, RTO/RPO</td></tr>
        <tr><td><code>CRY</code></td><td>Cryptography &amp; Key Management</td><td>8</td><td>Standard di crittografia, rotazione delle chiavi, gestione dei certificati</td></tr>
        <tr><td><code>CMP</code></td><td>Compliance &amp; Assurance</td><td>9</td><td>Conformità normativa, audit interno, prontezza all'audit esterno</td></tr>
        <tr><td><code>AIG</code></td><td>Governance e affidabilità dell'IA</td><td>27</td><td>Politiche e inventario dell'IA, gestione dei rischi dell'IA, equità, trasparenza, IA di terze parti</td></tr>
    </table>

    <h3>Come Rispondere alle Domande</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Valutazione &amp; Audit</span> &rarr; <span class="menu-label">Questionario di Valutazione</span>.</li>
        <li>Trova la tua valutazione nell'elenco e fai clic su <span class="btn-label">Apri</span>.</li>
        <li>Vedrai i 15 domini di sicurezza elencati come una riga di schede (GOV, IAM, DSP e così via). Fai clic su una scheda per vedere le domande di quel dominio, o su <strong>Tutti i domini</strong> per vedere tutte le domande.</li>
        <li>Per ogni domanda, devi fornire due informazioni:
            <ul>
                <li><span class="field-label">Livello di Maturità</span> &mdash; Quanto è matura l'implementazione di questo controllo nella tua organizzazione? La scala è 1&ndash;4 per impostazione predefinita, o 1&ndash;5 con un modello di maturità personalizzato (vedi <a href="#admin-risk-scoring">Modelli di Maturità Configurabili</a>).
                    <ul>
                        <li><strong>1 &mdash; Iniziale/Ad Hoc:</strong> Nessun processo formale. Eseguito in modo inconsistente o per niente.</li>
                        <li><strong>2 &mdash; In Sviluppo:</strong> Esistono alcuni processi ma non vengono seguiti in modo coerente. Parzialmente documentato.</li>
                        <li><strong>3 &mdash; Definito:</strong> Processi formali e documentati sono in atto e seguiti in modo coerente.</li>
                        <li><strong>4 &mdash; Gestito/Ottimizzato:</strong> I processi sono misurati, monitorati e continuamente migliorati.</li>
                    </ul>
                </li>
                <li><span class="field-label">Stato di Conformità</span> &mdash; Il tuo stato di conformità per questa domanda:
                    <ul>
                        <li><strong>Conforme</strong> &mdash; Completamente implementato e soddisfa il requisito</li>
                        <li><strong>Parziale</strong> &mdash; Parzialmente implementato; rimangono alcune lacune</li>
                        <li><strong>Non Conforme</strong> &mdash; Non implementato o non soddisfa il requisito</li>
                        <li><strong>Non Applicabile</strong> &mdash; Questa domanda non si applica alla tua organizzazione</li>
                    </ul>
                </li>
            </ul>
        </li>
        <li>Facoltativamente, aggiungi <span class="field-label">Note</span> per spiegare la tua risposta. È altamente raccomandato &mdash; gli auditor vorranno vedere il tuo ragionamento.</li>
        <li>Le tue risposte si <strong>salvano automaticamente</strong> mentre lavori. Non è necessario fare clic su un pulsante di salvataggio. Se modifichi una risposta già validata, questa torna In attesa in modo da poter essere controllata di nuovo.</li>
        <li>Continua a rispondere alle domande in tutti i 15 domini. Non è necessario completare tutto in una sola sessione &mdash; torna in qualsiasi momento per riprendere.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Suggerimento &mdash; La maturità determina la conformità:</strong> Quando imposti un livello di maturità, il sistema può derivare automaticamente lo stato di conformità: Maturità 3-4 = Conforme, Maturità 2 = Parziale, Maturità 1 = Non Conforme. Puoi ignorare questa impostazione se necessario.
    </div>

    <div class="callout callout-warning">
        <strong>Importante:</strong> Ogni domanda a cui rispondi mappa ai requisiti su più framework. Ad esempio, rispondere a una domanda sull'"Autenticazione a più fattori" (nel dominio IAM) aggiorna simultaneamente i tuoi punteggi di conformità per SOC 2, ISO 27001, PCI DSS, NIST CSF e CMMC. Non è mai necessario rispondere allo stesso concetto due volte.
    </div>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment-questions.png" alt="Answering questions in the assessment questionnaire" loading="lazy">
        <figcaption><strong>Rispondere al questionario.</strong> L'intestazione tiene traccia del <em>Progresso</em>, della <em>Maturità CSF</em> in tempo reale e della <em>Conformità</em> mentre lavori. Le schede del dominio (GOV, IAM, DSP, &hellip;) mostrano ciascuna il punteggio corrente di quel dominio; fai clic su una per passare alle sue domande. Per ogni domanda imposti un livello di <strong>Maturità</strong> (1&ndash;4 per impostazione predefinita, 1&ndash;5 con modello personalizzato, o N/A) e uno stato di <strong>Conformità</strong> &mdash; le risposte si salvano automaticamente. Usa <span class="btn-label">Mostra Domande Senza Risposta</span> per trovare quelle rimanenti.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step3">
    <h2>Passo 3: Carica le Prove</h2>
    <p>Le prove dimostrano che le tue risposte sono accurate. Gli auditor si aspetteranno di vedere prove per ogni affermazione di conformità. Le prove possono includere screenshot, esportazioni di configurazione, documenti di policy, log di audit, certificati e altro.</p>

    <h3>Come Caricare le Prove Durante una Valutazione</h3>
    <ol class="steps">
        <li>Mentre rispondi a una domanda nel <span class="menu-label">Questionario di Valutazione</span>, fai clic su <span class="btn-label">Note</span> in quella domanda. Il pannello che si apre contiene una sezione <strong>Allegati delle evidenze</strong>.</li>
        <li>Seleziona un file dal tuo computer. I tipi supportati includono PDF, immagini (PNG, JPG), documenti Word, fogli di calcolo Excel e file di testo.</li>
        <li>Fai clic su <span class="btn-label">Carica</span>.</li>
        <li>Il nome del file diventa il titolo della prova, quindi dai al file un nome chiaro prima di caricarlo (es. "Screenshot Configurazione MFA - Console Admin Okta.png").</li>
        <li>La prova viene automaticamente collegata alla domanda di valutazione corrente.</li>
        <li>Puoi caricare più file di prova per domanda.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Sicurezza:</strong> Tutti i file di prova caricati vengono crittografati (AES-256-CBC) prima di essere archiviati nel database. Quando scarichi le prove, vengono decrittografate al momento. Questo garantisce che i documenti di conformità sensibili siano protetti a riposo.
    </div>

    <h3>Libreria delle Prove</h3>
    <p>Puoi anche gestire le prove separatamente tramite <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Prove &amp; Monitoraggio</span> &rarr; <span class="menu-label">Libreria delle Prove</span>. Questa pagina mostra tutte le prove di tutte le valutazioni e i controlli, con filtro per tipo, stato e data di scadenza.</p>
</div>


<div class="doc-section" id="grc-step4">
    <h2>Passo 4: Visualizza i Tuoi Punteggi di Conformità</h2>
    <p>Man mano che rispondi alle domande, la piattaforma calcola in tempo reale la tua percentuale di conformità per ogni framework.</p>

    <h3>Visualizzazione dei Punteggi nella Pagina Framework</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Conformità</span> &rarr; <span class="menu-label">Framework</span>.</li>
        <li>In cima alla pagina, vedrai un menu a discesa <span class="field-label">Valutazione</span>. Seleziona la valutazione di cui vuoi vedere i punteggi. Per impostazione predefinita, è selezionata la valutazione più recente.</li>
        <li>Sotto il menu a discesa, vedrai le schede del framework &mdash; una per ogni framework di conformità che ha domande mappate ad esso. Ogni scheda mostra:
            <ul>
                <li>Un <strong>grafico a ciambella</strong> che mostra la <strong>Preparazione in base alle domande</strong> (es. 75%), con i conteggi su cui si basa riportati sotto</li>
                <li>Il <strong>codice e il nome del framework</strong> (es. "SOC2 &mdash; SOC 2 Type II")</li>
                <li>Il punteggio di <strong>Maturità Media</strong> (se esistono dati di maturità, visualizzato come es. "3,50 / 4,00")</li>
                <li>Conteggi metrici: <strong>Conforme</strong>, <strong>Parziale</strong>, <strong>Non Conforme</strong> e <strong>Domande mappate</strong></li>
            </ul>
        </li>
        <li>Fai clic su una qualsiasi scheda del framework per aprire il <strong>Report di Conformità</strong> dettagliato per quel framework.</li>
    </ol>

    <h3>Calcolo della Percentuale di Conformità</h3>
    <p>La percentuale di conformità viene calcolata come:</p>
    <div class="example-box">
        <strong>Formula:</strong> <code>(Conforme + Parziale &times; 0,5) &divide; Risposte Mappate Applicabili &times; 100</code><br><br>
        &bull; Le risposte <strong>Conformi</strong> contano come 100% complete<br>
        &bull; Le risposte <strong>Parziali</strong> contano come 50% complete<br>
        &bull; Le risposte <strong>Non Applicabili</strong> sono escluse dal calcolo<br>
        &bull; Le risposte <strong>Non Conformi</strong> e <strong>Non Valutate</strong> contano come 0%
    </div><p>La scheda del framework conta ogni risposta a una domanda mappata al framework. Il Report di Conformità assegna un punteggio a ogni requisito, quindi la sua percentuale può essere diversa da quella della scheda.</p>

    <h3>Framework Attualmente Supportati</h3>
    <table class="doc-table">
        <tr><th>Framework</th><th>Versione</th><th>Domande Mappate</th></tr>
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
    <h2>Passo 5: Genera un Report di Conformità per Framework</h2>
    <p>Una volta risposto alle domande, puoi generare un report di conformità dettagliato per qualsiasi framework. Questo report è adatto per essere condiviso con auditor, autorità di regolamentazione o management.</p>

    <h3>Come Generare un Report</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Conformità</span> &rarr; <span class="menu-label">Framework</span>.</li>
        <li>Seleziona la tua valutazione dal menu a discesa <span class="field-label">Valutazione</span> in cima.</li>
        <li>Fai clic sulla scheda del framework su cui vuoi fare il report (es. "SOC2 &mdash; SOC 2 Type II").</li>
        <li>Si apre la pagina <strong>Report di Conformità del Framework</strong>, che mostra:
            <ul>
                <li><strong>Intestazione del Report</strong> &mdash; Nome del framework, titolo della valutazione, tipo, stato, ambito, auditor principale, date e <strong>Copertura dei requisiti</strong>, con i conteggi su cui si basa e il numero di requisiti senza alcuna domanda mappata</li>
                <li><strong>Statistiche Riassuntive</strong> &mdash; Schede cliccabili che mostrano il Totale dei Requisiti, Conformi, Parziali, Non Conformi, Non Valutati e conteggi N/A</li>
                <li><strong>Schede dei Requisiti</strong> &mdash; Una scheda per ogni requisito del framework, che mostra il riferimento del requisito, il titolo, il badge di stato e tutte le domande mappate con le relative risposte</li>
            </ul>
        </li>
        <li>Per <strong>filtrare i requisiti per stato</strong>, fai clic su una delle schede delle statistiche riassuntive in cima. Ad esempio, fai clic su <strong>Non Conforme</strong> per mostrare solo i requisiti non conformi. Fai di nuovo clic (o fai clic su "Totale Requisiti") per mostrare tutti.</li>
        <li>Per <strong>stampare il report</strong>, fai clic sul pulsante <span class="btn-label">Stampa Report</span> in cima. Si aprirà la finestra di dialogo di stampa del browser. Puoi stampare su carta o selezionare "Salva come PDF" per creare un file PDF.</li>
    </ol>

    <h3>Cosa Mostra Ogni Scheda del Requisito</h3>
    <p>Per ogni requisito nel report, vedrai:</p>
    <ul>
        <li><strong>Riferimento del Requisito</strong> &mdash; Il numero di riferimento ufficiale (es. "CC6.1" per SOC 2)</li>
        <li><strong>Titolo del Requisito</strong> &mdash; Cosa dice il requisito</li>
        <li><strong>Badge di Stato</strong> &mdash; Codificato a colori: verde (Conforme), ambra (Parziale), rosso (Non Conforme), grigio (Non Valutato / N/A)</li>
        <li><strong>Domande Mappate</strong> &mdash; Ogni domanda che mappa a questo requisito, che mostra:
            <ul>
                <li>Riferimento e testo della domanda</li>
                <li>Livello di maturità (1-4) con una barra visiva</li>
                <li>Stato di conformità</li>
                <li>Stato di validazione (In attesa, Validato, Rifiutato, Necessita di Revisione)</li>
                <li>Nome e data del valutatore</li>
                <li>Forza della mappatura (Esatta, Forte, Parziale, Correlata)</li>
                <li>Note del valutatore</li>
                <li>Note di validazione</li>
                <li>Allegati di prova (con link di download)</li>
            </ul>
        </li>
    </ul>
</div>


<div class="doc-section" id="grc-fairscore">
    <h2>Dashboard del Punteggio di Maturità CSF</h2>
    <p>La pagina <strong>Punteggio di Maturità CSF</strong> fornisce una dashboard visiva che mostra la maturità della tua organizzazione in tutti i 15 domini di sicurezza, allineata al NIST Cybersecurity Framework.</p>

    <h3>Come Accedere</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Valutazione &amp; Audit</span> &rarr; <span class="menu-label">Punteggio di Maturità CSF</span>.</li>
        <li>Se hai più valutazioni, seleziona quella desiderata dal menu a discesa.</li>
        <li>La pagina mostra:
            <ul>
                <li><strong>Punteggio FAIR Complessivo</strong> &mdash; Un punteggio di maturità medio ponderato su tutti i domini</li>
                <li><strong>Grafico Radar</strong> &mdash; Un grafico visivo a ragno/radar che traccia i tuoi punteggi su tutti i 15 domini</li>
                <li><strong>Schede Punteggio del Dominio</strong> &mdash; Schede individuali per ogni dominio che mostrano maturità media, domande risposte e suddivisione della conformità</li>
                <li><strong>Preparazione per framework in base alle domande</strong> &mdash; Barre orizzontali che mostrano, per ogni framework, quante domande mappate sono soddisfatte</li>
                <li><strong>Mappa di calore dei rischi</strong> &mdash; Rischi attivi per probabilità e impatto, con un collegamento al Registro dei Rischi completo</li><li><strong>Analisi dei gap - Principali rilievi</strong> &mdash; Una tabella delle domande con risposta Parziale o Non Conforme e dei requisiti del framework su cui ciascuna incide</li>
            </ul>
        </li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grc-fairscore.png" alt="CSF Maturity Score dashboard with radar chart" loading="lazy">
        <figcaption><strong>Modulo GRC &rarr; Punteggio di Maturità CSF.</strong> Le quattro tessere principali &mdash; <em>Punteggio di Maturità CSF</em> (scala 1&ndash;4 per impostazione predefinita, o 1&ndash;5 con modello personalizzato), <em>Tasso di Conformità</em>, <em>Domande Risposte</em> e <em>Lacune Trovate</em> &mdash; riassumono la tua postura a colpo d'occhio. Il <strong>Radar di Maturità dei Domini di Sicurezza</strong> traccia tutti i 15 domini, e l'elenco a destra fornisce il punteggio medio esatto di ogni dominio. Scegli la valutazione che vuoi dal menu a discesa in cima.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-gaps">
    <h2>Analisi delle Lacune</h2>
    <p>La pagina <strong>Analisi delle Lacune</strong> raccoglie tutte le debolezze riscontrate durante una valutazione &mdash; ogni domanda con risposta <strong>Non Conforme</strong> o <strong>Parziale</strong> &mdash; in un elenco di lavoro prioritizzato. Risponde alla domanda "dove siamo carenti e cosa influenza ogni carenza?"</p>

    <h3>Come Accedere</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Valutazione &amp; Audit</span> &rarr; <span class="menu-label">Lacune</span>.</li>
        <li>Seleziona la valutazione che vuoi analizzare dal menu a discesa <span class="field-label">Valutazione</span>.</li>
    </ol>

    <h3>Cosa Mostra la Pagina</h3>
    <p>Quattro tessere riassuntive in cima contano le tue <strong>Lacune Totali</strong>, <strong>Non Conformi</strong>, <strong>Parziali</strong> e le lacune <strong>Con Rischio Collegato</strong>. Sotto di esse, ogni lacuna è elencata come riga con:</p>
    <ul>
        <li><strong>Gravità</strong> &mdash; un badge: <em>Non Conforme</em> (rosso) o <em>Parziale</em> (ambra).</li>
        <li><strong>Dominio</strong> e <strong>Rif.</strong> &mdash; il dominio di sicurezza e il riferimento esatto della domanda (es. <code>GOV-08</code>).</li>
        <li><strong>Riscontro</strong> &mdash; il testo della domanda che descrive cosa manca.</li>
        <li><strong>Impatto sul Framework</strong> &mdash; badge per ogni requisito del framework influenzato da questa lacuna, in modo da poter vedere a colpo d'occhio se una singola correzione migliora SOC 2, ISO 27001, PCI DSS e altro ancora contemporaneamente.</li>
        <li><strong>Rischio</strong> &mdash; se è stato registrato un rischio per questa lacuna, e un'azione <span class="btn-label">Visualizza</span> per aprire il dettaglio completo.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/grc-gaps.png" alt="Gap Analysis page listing non-conforming and partial findings" loading="lazy">
        <figcaption><strong>Modulo GRC &rarr; Lacune.</strong> Ogni risposta non conforme o parziale diventa una lacuna. La colonna <strong>Impatto sul Framework</strong> mostra quali requisiti su ogni framework la lacuna tocca &mdash; chiudere una lacuna può migliorare più framework contemporaneamente.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-frameworks">
    <h2>Pagina Framework</h2>
    <p>La pagina <strong>Framework</strong> è il tuo hub centrale per visualizzare lo stato di conformità su tutti i framework supportati. Mostra dati di conformità basati sulla valutazione.</p>

    <h3>Come Usarla</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Conformità</span> &rarr; <span class="menu-label">Framework</span>.</li>
        <li>Seleziona una valutazione dal menu a discesa <span class="field-label">Valutazione</span>. La pagina predefinita è la valutazione più recente.</li>
        <li>La pagina mostra le schede del framework in una griglia. Appaiono solo i framework con domande mappate. Ogni scheda mostra la <strong>Preparazione in base alle domande</strong> (la percentuale di domande mappate soddisfatte), il punteggio di maturità e i conteggi metrici.</li>
        <li>Fai clic su una scheda del framework per aprire il report di conformità dettagliato.</li>
    </ol>

    <figure class="doc-figure">
        <img src="app/docs/grc-frameworks.png" alt="Compliance Frameworks page with per-framework compliance cards" loading="lazy">
        <figcaption><strong>Modulo GRC &rarr; Framework.</strong> Le tessere superiori contano i tuoi framework, la prontezza media, i requisiti totali e quanti <em>necessitano di attenzione</em>. Ogni scheda mostra il grafico a ciambella di conformità di un framework, la sua maturità media e la suddivisione Conforme / Parziale / Non Conforme / Domande mappate. Fai clic su qualsiasi scheda per aprire il report completo di conformità di quel framework. La percentuale della scheda è la prontezza per domande: quante domande mappate sono soddisfatte. Il report conta invece i requisiti, quindi le due cifre differiscono.</figcaption>
    </figure>

    <h3>Albero dei Requisiti del Framework</h3>
    <p>Ogni framework ha anche un elenco dei requisiti. Per aprirlo, apri il report di conformità di un framework e fai clic su <span class="btn-label">Torna al framework</span>. (Se non hai ancora valutazioni, anche facendo clic sulla scheda di un framework si apre questo elenco.) L'elenco mostra tutti i requisiti del framework con riferimento, titolo, descrizione e controlli mappati. Gli amministratori e gli utenti Cyber GRC possono aggiungere e modificare requisiti qui.</p>
</div>


<div class="doc-section" id="grc-controls">
    <h2>Controlli Interni</h2>
    <p>I <strong>Controlli Interni</strong> sono le misure di sicurezza specifiche che la tua organizzazione ha implementato. Esempi: "Autenticazione a più fattori su tutti i sistemi," "Backup crittografati giornalieri," "Test di penetrazione annuale."</p>

    <h3>Come Creare un Controllo</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Conformità</span> &rarr; <span class="menu-label">Controlli Interni</span>.</li>
        <li>Fai clic su <span class="btn-label">+ Nuovo Controllo</span>.</li>
        <li>Compila i campi:
            <ul>
                <li><span class="field-label">Titolo</span>: un nome breve (per esempio "MFA per tutti gli account utente")</li>
                <li><span class="field-label">Descrizione</span>: cosa fa questo controllo</li>
                <li><span class="field-label">Tipo</span>: Preventivo, Investigativo, Correttivo o Direttivo</li>
                <li><span class="field-label">Categoria</span>: Tecnico, Amministrativo o Fisico</li>
                <li><span class="field-label">Stato</span>: Pianificato, In corso, Implementato o Non applicabile</li>
                <li><span class="field-label">Responsabile</span>: la persona responsabile (membri dei gruppi Administrator e Cyber GRC)</li>
                <li><span class="field-label">Frequenza</span>: con quale frequenza viene eseguito il controllo (Continua, Giornaliera, Settimanale, Mensile, Trimestrale, Annuale o Ad hoc)</li>
                <li><span class="field-label">Livello di rischio</span>: Basso, Medio, Alto o Critico</li>
            </ul>
        </li>
        <li>Fai clic su <span class="btn-label">Crea controllo</span>.</li>
        <li>Apri il controllo e usa <span class="btn-label">Aggiungi mappatura</span> per collegare i requisiti dei framework che soddisfa, con copertura completa o parziale. Un controllo può coprire requisiti di più framework.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Vantaggio Chiave &mdash; Mappatura Cross-Framework:</strong> Un singolo controllo come "MFA" può soddisfare i requisiti di SOC 2 (CC6.1), ISO 27001 (A.8.5), PCI DSS (8.4.2) e NIST CSF (PR.AC-7) contemporaneamente. Mappalo una volta e copre tutti i framework.
    </div>
</div>


<div class="doc-section" id="grc-crosswalk">
    <h2>Crosswalk dei Framework</h2>
    <p>Il <strong>Crosswalk dei Framework</strong> mostra come la conformità a un framework fornisce automaticamente copertura per un altro. Ad esempio, se sei conforme a SOC 2, quanto di ISO 27001 copri già?</p>

    <h3>Come Usarlo</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Conformità</span> &rarr; <span class="menu-label">Crosswalk dei Framework</span>.</li>
        <li>Seleziona un <span class="field-label">Framework di Origine</span> (il framework che hai già completato, es. "SOC 2").</li>
        <li>Seleziona un <span class="field-label">Framework di Destinazione</span> (il framework con cui vuoi confrontare, es. "ISO 27001").</li>
        <li>Fai clic su <span class="btn-label">Genera crosswalk</span>. La pagina mostra quali requisiti di destinazione sono coperti dai controlli di origine e quali presentano lacune.</li>
    </ol>
</div>


<div class="doc-section" id="grc-evidence">
    <h2>Libreria delle Prove</h2>
    <p>La <strong>Libreria delle Prove</strong> è un archivio centralizzato per tutte le prove di conformità della tua organizzazione.</p>

    <h3>Come Caricare le Prove</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Prove &amp; Monitoraggio</span> &rarr; <span class="menu-label">Libreria delle Prove</span>.</li>
        <li>Fai clic su <span class="btn-label">+ Carica Prova</span>.</li>
        <li>Compila <span class="field-label">Titolo</span>, <span class="field-label">Tipo di evidenza</span> (screenshot, documento, certificato, configurazione, report, ecc.), <span class="field-label">Descrizione</span> e, se l'evidenza scade, <span class="field-label">Valido fino al (facoltativo)</span>.</li>
        <li>Seleziona il file da caricare oppure inserisci un link al luogo in cui è conservata l'evidenza.</li>
        <li>Fai clic su <span class="btn-label">Carica evidenza</span>. Il file viene crittografato e archiviato in modo sicuro.</li>
        <li>Puoi poi collegare questa evidenza a controlli specifici o a risposte di valutazione.</li>
    </ol>

    <h3>Stati delle Prove</h3>
    <table class="doc-table">
        <tr><th>Stato</th><th>Significato</th></tr>
        <tr><td><strong>Corrente</strong></td><td>Prova attiva e valida</td></tr>
        <tr><td><strong>Scaduta</strong></td><td>Oltre la data di scadenza &mdash; deve essere aggiornata</td></tr>
        <tr><td><strong>Sostituita</strong></td><td>Rimpiazzata da prove più recenti</td></tr>
        <tr><td><strong>In scadenza</strong></td><td>Valida, ma scade entro 30 giorni</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-policies">
    <h2>Gestione delle Policy</h2>
    <p>La pagina <strong>Policy</strong> fornisce un ciclo di vita completo delle policy &mdash; dalla bozza fino all'approvazione, alla pubblicazione e alla revisione periodica.</p>

    <h3>Come Creare una Policy</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Gestione Policy</span> &rarr; <span class="menu-label">Policy</span>.</li>
        <li>Fai clic su <span class="btn-label">+ Nuova Policy</span>.</li>
        <li>Compila il titolo, la categoria (Sicurezza, Privacy, Conformità, Controllo degli accessi, Risposta agli incidenti, Continuità operativa, Risorse umane, IT, Operazioni o Altro) e quanti mesi possono trascorrere tra una revisione e l'altra.</li>
        <li>Scrivi il contenuto della policy. È supportata la formattazione Markdown. La pagina lo mostra formattato. Il responsabile riceve un'email quando la revisione scade entro 30 giorni o è in ritardo, al massimo una volta a settimana.</li>
        <li>Fai clic su <span class="btn-label">Crea policy</span>. La policy inizia nello stato <span class="status-label">Bozza</span>.</li>
        <li>Quando è pronta, falla avanzare attraverso <strong>Revisione</strong> &rarr; <strong>Approvata</strong> &rarr; <strong>Pubblicata</strong>. I lettori potranno quindi confermare di averne preso visione.</li>
    </ol>

    <h3>Ciclo di Vita della Policy</h3>
    <p><span class="status-label">Bozza</span> &rarr; <span class="status-label">Revisione</span> &rarr; <span class="status-label">Approvata</span> &rarr; <span class="status-label">Pubblicata</span> &rarr; (Revisione Periodica o <span class="status-label">Ritirata</span>)</p><p>I dettagli di una policy (titolo, categoria, responsabile, frequenza di revisione) si possono cambiare senza una nuova versione. Una nuova frequenza sposta la prossima data di revisione.</p>
</div>


<div class="doc-section" id="grc-audits">
    <h2>Audit &amp; Riscontri</h2>
    <p>La pagina <strong>Audit</strong> gestisce il ciclo di vita completo dell'audit &mdash; dalla pianificazione attraverso il lavoro sul campo, i riscontri, la rimediazione e la chiusura.</p>

    <h3>Come Creare un Audit</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Valutazione &amp; Audit</span> &rarr; <span class="menu-label">Audit</span>.</li>
        <li>Fai clic su <span class="btn-label">+ Nuovo Audit</span>.</li>
        <li>Compila il titolo, il tipo (Interno, Esterno, Certificazione, Sorveglianza, Preparazione), <span class="field-label">Framework</span>, <span class="field-label">Auditor responsabile</span>, <span class="field-label">Inizio pianificato</span> e <span class="field-label">Fine pianificata</span>.</li>
        <li>Fai clic su <span class="btn-label">Crea audit</span>. Il report di audit si apre con un testo modello; <span class="btn-label">Redigi con l'IA</span> scrive una bozza se è configurata una piattaforma AI.</li>
    </ol>

    <h3>Registrazione dei rilievi</h3>
    <p>I rilievi sono conservati all'interno del relativo audit; non esiste una pagina separata dei rilievi.</p>
    <ol class="steps">
        <li>Apri un audit e fai clic su <span class="btn-label">Aggiungi rilievo</span>.</li>
        <li>Compila <span class="field-label">Titolo del rilievo</span>, <span class="field-label">Gravità</span> (Informativo, Basso, Medio, Alto, Critico), <span class="field-label">Tipo di rilievo</span> (Non conformità, Osservazione, Opportunità, Punto di forza) e <span class="field-label">Descrizione</span>.</li>
        <li>Collega il rilievo a un requisito o a un controllo correlato.</li>
        <li>In <strong>Piani di rimedio</strong>, assegna la correzione a una persona con una data obiettivo.</li>
        <li>Segui il rilievo finché non è <strong>Chiuso verificato</strong>, oppure registralo come <strong>Rischio accettato</strong>.</li>
    </ol>

    <h3>Stati degli Audit</h3>
    <table class="doc-table">
        <tr><th>Stato</th><th>Significato</th></tr>
        <tr><td><strong>Pianificazione</strong></td><td>Definizione di ambito, obiettivi e pianificazione</td></tr>
        <tr><td><strong>Lavoro sul Campo</strong></td><td>Test attivi, revisione delle prove e interviste</td></tr>
        <tr><td><strong>Reportistica</strong></td><td>Redazione del report di audit e documentazione dei riscontri</td></tr>
        <tr><td><strong>Rimediazione</strong></td><td>I riscontri sono stati segnalati; il team sta risolvendo i problemi</td></tr>
        <tr><td><strong>Chiuso</strong></td><td>Tutti i riscontri risolti e audit completato</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-risks">
    <h2>Registro dei Rischi</h2>
    <p>Il <strong>Registro dei Rischi</strong> traccia i rischi organizzativi con punteggi di probabilità/impatto, piani di trattamento e collegamenti ai controlli.</p>

    <h3>Come Aggiungere un Rischio</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Valutazione &amp; Audit</span> &rarr; <span class="menu-label">Registro dei Rischi</span>.</li>
        <li>Fai clic su <span class="btn-label">+ Nuovo Rischio</span>.</li>
        <li>Compila <span class="field-label">Titolo del rischio</span>, <span class="field-label">Descrizione</span> e <span class="field-label">Categoria</span> (Strategico, Operativo, Finanziario, Conformità, Reputazionale, Tecnologico, Terze parti).</li>
        <li>Imposta <span class="field-label">Probabilità</span> (Rara, Improbabile, Possibile, Probabile, Quasi certa) e <span class="field-label">Impatto</span> (Insignificante, Minore, Moderato, Grave, Catastrofico).</li>
        <li>Il sistema calcola il <strong>Punteggio di rischio inerente</strong> (Probabilità &times; Impatto, su una scala da 1 a 25).</li>
        <li>Seleziona un <span class="field-label">Trattamento</span>: Accetta, Mitiga, Trasferisci o Evita.</li>
        <li>Collega i controlli interni che mitigano il rischio e inserisci il <strong>Punteggio di rischio residuo</strong> che rimane. Se lasciato vuoto, è uguale al punteggio inerente.</li>
    </ol>
</div>


<div class="doc-section" id="grc-monitors">
    <h2>Monitor Continui</h2>
    <p>I <strong>Monitor Continui</strong> sono controlli automatizzati che verificano i tuoi controlli di sicurezza in base a una pianificazione (oraria, giornaliera, settimanale o mensile).</p>

    <h3>Come Creare un Monitor</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Prove &amp; Monitoraggio</span> &rarr; <span class="menu-label">Monitor Continui</span>.</li>
        <li>Fai clic su <span class="btn-label">+ Nuovo Monitor</span>.</li>
        <li>Compila il nome del monitor, il collettore (cosa viene controllato), la frequenza di esecuzione (Oraria, Giornaliera, Settimanale, Mensile) e le impostazioni del collettore in JSON. Scegli anche l'integrazione da cui legge: un monitor non si può salvare senza.</li>
        <li>Collega il monitor a un controllo interno.</li>
        <li>Salvalo. Un monitor abilitato viene eseguito automaticamente secondo la sua pianificazione; puoi disabilitarlo in qualsiasi momento.</li>
        <li>Visualizza i risultati (Superato, Fallito, Errore, Avviso) e la cronologia di esecuzione nella pagina dei dettagli del monitor. Per eseguire subito un controllo, fai clic su <span class="btn-label">Esegui ora</span> in quella pagina e conferma.</li>
    </ol>
</div>


<div class="doc-section" id="grc-tasks">
    <h2>Casella delle Attività</h2>
    <p>La <strong>Casella delle Attività</strong> mostra tutte le attività GRC assegnate a te su tutte le valutazioni. Le attività vengono create durante le valutazioni per delegare lavoro come raccolta di prove, rimediazione, revisioni o documentazione. Gli amministratori e il team GRC possono annullare un'attività e riaprirla in seguito.</p>

    <h3>Come Usarla</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Valutazione &amp; Audit</span> &rarr; <span class="menu-label">Casella delle Attività</span>.</li>
        <li>Vedrai un elenco di attività assegnate a te. Ogni attività mostra: titolo, tipo (Richiesta di Prove, Rimediazione, Revisione, Documentazione, Implementazione), priorità, data di scadenza e stato.</li>
        <li>Filtra l'elenco per stato o priorità e usa il nome della <span class="field-label">Valutazione</span> di ogni attività per vedere a cosa appartiene.</li>
        <li>Fai clic su <span class="btn-label">Inizia a lavorare</span> quando inizi un'attività e su <span class="btn-label">Segna come completata</span> quando è terminata.</li>
    </ol>
</div>


<div class="doc-section" id="grc-dashboard">
    <h2>Dashboard GRC</h2>
    <p>La <strong>Dashboard GRC</strong> è il tuo centro di comando per la conformità &mdash; una panoramica a pagina singola dell'intera postura GRC.</p>

    <h3>Cosa Mostra la Dashboard</h3>
    <ul>
        <li><strong>Panoramica della conformità ai framework</strong> e <strong>Preparazione ai framework</strong>: percentuali di conformità per ogni framework</li>
        <li><strong>Stato di implementazione dei controlli</strong>: quanti controlli sono implementati e quanti sono pianificati</li>
        <li><strong>Evidenze attuali</strong> ed <strong>Evidenze in scadenza (30g)</strong>: le evidenze valide e quelle da rinnovare a breve</li>
        <li><strong>Rilievi aperti</strong> e <strong>Rimedi in ritardo</strong>: rilievi di audit ancora da correggere</li>
        <li><strong>Politiche da rivedere</strong>: policy la cui data di revisione è arrivata</li>
        <li><strong>Stato del monitoraggio continuo</strong>: esito positivo o negativo dei monitor continui</li>
    </ul>

    <h3>Come Accedere</h3>
    <p>Vai su <span class="menu-label">Modulo GRC</span> &rarr; <span class="menu-label">Conformità</span> &rarr; <span class="menu-label">Dashboard GRC</span>.</p>
</div>


<!-- ================================================================
     TPRM MODULE
     ================================================================ -->
<div class="doc-section" id="tprm-overview">
    <h2>Modulo TPRM: Cos'è la Gestione del Rischio di Terze Parti?</h2>
    <p>Ogni azienda si affida a fornitori esterni &mdash; provider cloud, società di gestione paghe, piattaforme di marketing, consulenti IT. Ogni fornitore può avere accesso ai tuoi dati o sistemi. Il <strong>TPRM</strong> ti aiuta a rispondere: "Quanto è rischioso ogni fornitore e stanno proteggendo i nostri dati?"</p>
    <ul>
        <li>Aggiungi e monitora tutti i tuoi fornitori in un unico posto</li>
        <li>Assegna un livello di rischio (Tier 1 = rischio più elevato, Tier 3 = più basso)</li>
        <li>Invia questionari di sicurezza (valutazioni) ai fornitori</li>
        <li>Assegna automaticamente punteggi ai fornitori usando servizi esterni di valutazione della sicurezza</li>
        <li>Esegui analisi quantitative del rischio (FAIR) per stimare le potenziali perdite finanziarie</li>
        <li>Monitora il rischio di quarte parti (i fornitori dei tuoi fornitori)</li>
        <li>Individua le applicazioni SaaS non gestite (Shadow SaaS)</li>
        <li>Verifica i fornitori rispetto alla legge sulla privacy della California e conserva i relativi contratti, firme e rinnovi (<a href="#legal-overview">La sezione Legale</a>)</li>
    </ul>
</div>

<div class="doc-section" id="tprm-add-vendor">
    <h2>Aggiungere un Nuovo Fornitore</h2>
    <ol class="steps">
        <li>Nella barra laterale sinistra, espandi <span class="menu-label">Modulo TPRM</span>, quindi espandi la sezione <span class="menu-label">Stakeholder</span>.</li>
        <li>Fai clic su <span class="menu-label">Nuova richiesta</span>. Si apre il modulo di onboarding creato dal tuo amministratore. Se ce n'è più di uno, scegli quello adatto.</li>
        <li>Rispondi alle domande obbligatorie, contrassegnate nel modulo. Le più importanti sono:
            <ul>
                <li><strong>Denominazione legale</strong> dell'azienda</li>
                <li><strong>Dominio principale</strong>, senza https:// (per esempio "acmecloud.com"). Le valutazioni di sicurezza lo usano per trovare il fornitore</li>
                <li><strong>Contatto principale</strong>: nome, email e telefono</li>
                <li><strong>Dati che il fornitore tratterà</strong>: il numero di record PII, PII sensibili (SPII) e SOX</li>
                <li>Domande sulla <strong>Privacy California (CCPA)</strong>, quando il <a href="#legal-ccpa">modulo CCPA</a> è attivo</li>
            </ul>
        </li>
        <li>Salva il modulo. Il fornitore inizia nello stato <span class="status-label">Bozza</span>. Vedi <a href="#onboarding-workflow">Onboarding Fornitori</a> per inviarlo in revisione.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Spiegazione dei Tier dei Fornitori:</strong><br>
        &bull; <strong>Livello 1 - Critico</strong>: una violazione potrebbe causare un danno finanziario reale, oppure un'interruzione potrebbe compromettere gravemente l'attività. Punteggio ricalcolato ogni mese.<br>
        &bull; <strong>Livello 2 - Standard</strong>: sono possibili danni finanziari o sanzioni, ma molto minori. Punteggio ricalcolato ogni 90 giorni.<br>
        &bull; <strong>Livello 3 - Priorità bassa</strong>: dati e rischio finanziario minimi o nulli. Punteggio ricalcolato una volta all'anno.
    </div>
</div>

<div class="doc-section" id="tprm-lifecycle">
    <h2>Ciclo di Vita del Fornitore</h2>
    <p>Un fornitore inizia come richiesta e passa attraverso questi stati:</p>
    <p><span class="status-label">Bozza</span> &rarr; <span class="status-label">Inviata</span> &rarr; <span class="status-label">In revisione</span>, <span class="status-label">Revisione con IA</span> o <span class="status-label">Valutazione</span> &rarr; <span class="status-label">Approvata</span> o <span class="status-label">Respinta</span></p>
    <p>Ogni stato è spiegato in <a href="#onboarding-workflow">Onboarding Fornitori</a>. Un fornitore che non utilizzi più viene contrassegnato come <span class="status-label">Inattivo</span>. Un fornitore approvato viene riesaminato ogni 365 giorni: apri <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Revisioni Annuali</span> &rarr; <span class="menu-label">Revisioni Fornitori</span> per vedere quali revisioni sono in ritardo o in scadenza, e fai clic su <span class="btn-label">Completa revisione</span> su un fornitore per eseguirne una. Un certificato nella scheda Documenti di un fornitore che sta per scadere compare nell'elenco attività Cyber, e gli utenti Cyber TPRM ricevono un'email 30 giorni prima della scadenza e una a scadenza avvenuta.</p>
</div>

<div class="doc-section" id="assessment-respondent">
    <h2>Rispondente alla Valutazione</h2>
    <p>Ogni fornitore pu&ograve; avere un <strong>Rispondente al Questionario</strong> designato -- un contatto specifico che riceve le valutazioni di sicurezza invece del contatto principale del fornitore.</p>
    <h3>Impostazione del rispondente</h3>
    <p>Apri la scheda <span class="menu-label">Dati Personalizzati</span> di un fornitore e scorri fino alla sezione <span class="field-label">Rispondente al Questionario</span>. Inserisci un nome e un indirizzo email, quindi spunta <span class="field-label">Usa come destinatario predefinito per le valutazioni di questo fornitore</span> e salva.</p>
    <p>Quando la casella &egrave; spuntata, tutte le future valutazioni inviate a questo fornitore vanno all'email del rispondente. Il rispondente pu&ograve; essere modificato in qualsiasi momento; le valutazioni in corso non sono interessate.</p>
    <div class="callout callout-info">
        <strong>Suggerimento:</strong> Usa questa funzione quando il questionario di sicurezza deve andare a un contatto tecnico specifico (es. un CISO o un responsabile IT) piuttosto che all'indirizzo email principale del fornitore registrato.
    </div>
</div>

<div class="doc-section" id="assessment-stakeholder-copy">
    <h2>Invia Valutazione allo Stakeholder</h2>
    <p>Quando crei o reinvii una valutazione, seleziona <span class="field-label">Invia anche allo stakeholder</span> per informare lo stakeholder del fornitore. Ogni stakeholder alternativo è elencato sotto <span class="field-label">Invia anche agli stakeholder alternativi:</span> con una propria casella di controllo. Per impostazione predefinita non è selezionato nulla. Il reinvio spedisce di nuovo il link per e-mail e lo proroga di 30 giorni. Una valutazione completata non può essere reinviata. Per inviare un'email al team quando un fornitore invia una valutazione, un amministratore la attiva in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni email</span> &rarr; <strong>Fornitore</strong> e sceglie Cyber TPRM, indirizzi specifici o entrambi. È disattivata per impostazione predefinita.</p>
    <p>Se scrivi una nota in <span class="field-label">Per lo stakeholder</span>, lo stakeholder riceve una propria copia dell'email con la nota in evidenza in alto; il fornitore non la vede mai. Il campo contiene già una nota standard; se la cancelli, lo stakeholder viene semplicemente messo in copia (CC). La compilazione del questionario resta comunque compito del fornitore.</p>
</div>

<div class="doc-section" id="tprm-assessments">
    <h2>Valutazioni dei Fornitori</h2>
    <p>Le valutazioni dei fornitori sono questionari di sicurezza inviati ai fornitori per valutarne la postura di sicurezza. <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Valutazioni Fornitori</span> &rarr; <span class="menu-label">Tutte le Valutazioni</span> le elenca; <span class="menu-label">In attesa</span> e <span class="menu-label">In corso</span> mostrano quelle ancora aperte.</p>
    <ol class="steps">
        <li>Apri un fornitore, vai alla scheda <strong>Valutazioni</strong> e fai clic su <span class="btn-label">+ Nuova valutazione</span>. Puoi iniziare anche dalla pagina Valutazioni Fornitori.</li>
        <li>Scegli il <span class="field-label">Tipo di valutazione</span> e la durata di validità del link, e controlla il contatto del fornitore che lo riceverà.</li>
        <li>Fai clic su <span class="btn-label">Crea valutazione</span>. Il fornitore riceve un'email con un link al questionario.</li>
        <li>Una volta inviata, aprila per esaminare le risposte. Per le valutazioni con regole sulle lacune, come il questionario CCPA, le risposte che non soddisfano il requisito sono elencate come lacune.</li>
    </ol>
</div>

<div class="doc-section" id="assessment-forms">
    <h2>Moduli di Valutazione: Scarica, Compila, Importa &amp; Compilazione automatica AI</h2>
    <p>Non tutti i fornitori vogliono rispondere a un questionario nel browser. Dalla pagina di una singola valutazione (<span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Valutazioni dei Fornitori</span> &rarr; apri una valutazione) puoi consegnare al fornitore una copia offline, riprendere un file completato, o lasciare che un provider AI precompili le risposte dai certificati del fornitore stesso. I pulsanti si trovano in una riga vicino alla parte superiore della valutazione.</p>

    <h3>Scarica la valutazione come file compilabile</h3>
    <ul>
        <li><span class="btn-label">Scarica il modulo da compilare (PDF)</span> &mdash; un modulo PDF compilabile. Ogni domanda diventa un vero campo del modulo, così il fornitore può digitare e spuntare le caselle direttamente nel file.</li>
        <li><span class="btn-label">Scarica il modulo da compilare (Excel)</span> &mdash; una vera cartella di lavoro <code>.xlsx</code> che può essere completata in Excel, Google Sheets o LibreOffice. Le domande a scelta singola ottengono menu a discesa nelle celle, e le domande condizionali si disattivano automaticamente quando non si applicano.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Il PDF compilabile ora funziona in qualsiasi browser, non solo in Adobe.</strong> Le caselle di controllo hanno aspetti predefiniti integrati, così vengono mostrate e commutate in Chrome, Edge e altri visualizzatori PDF integrati (in precedenza funzionavano solo in Adobe Acrobat/Reader). Un campo con nome digitato etichettato <strong>&ldquo;SIGNATURE (TYPE FULL NAME)&rdquo;</strong> consente a chiunque di firmare in qualsiasi visualizzatore; i campi di firma digitale e data di firma esclusivi di Adobe rimangono nascosti tranne che in Acrobat/Reader, che possono effettivamente usarli.
    </div>

    <h3>Importa una valutazione completata (PDF, Excel o CSV)</h3>
    <p>Quando il fornitore rimanda indietro il file completato, fai clic su <span class="btn-label">Importa Valutazione Completata</span> e caricalo. Il pulsante non viene mostrato quando una valutazione è completata o tutte le domande hanno una risposta. La piattaforma rileva automaticamente il formato &mdash; un <strong>PDF</strong>, <strong>Excel (.xlsx)</strong> o <strong>CSV</strong> completato &mdash; e unisce le risposte alle risposte esistenti della valutazione.</p>
    <div class="callout callout-warning">
        <strong>Il Riferimento del file deve corrispondere.</strong> Ogni file scaricato contiene un <strong>Riferimento</strong> nascosto (l'ID della valutazione). Se il Riferimento è mancante o appartiene a una valutazione diversa, l'importazione viene rifiutata e nulla viene scritto &mdash; così le risposte non possono mai finire sulla valutazione sbagliata.
    </div>

    <h3>Hai invece un certificato?</h3>
    <p>A un fornitore che completa una valutazione può essere offerta una scorciatoia: se possiede una certificazione pertinente, può caricarla invece di rispondere a ogni domanda. Il messaggio <strong>&ldquo;Hai un Certificato?&rdquo;</strong> ora mostra qualsiasi <strong>Istruzioni per il Caricamento del Certificato</strong> l'autore del template abbia scritto, quindi non è più limitato a ISO 27001 &mdash; un template può invitare un SOC 2 Type 2, un ISO 27001 o qualsiasi altro certificato. (Gli autori dei template impostano questo testo nel Generatore di Template; vedi <a href="#admin-templates">Generatore di Template di Valutazione</a>.)</p>

    <h3>Compilazione automatica AI dalle Certificazioni</h3>
    <p>Se il tuo amministratore ha configurato un <a href="#admin-ai">provider AI</a>, un revisore autorizzato può lasciare che l'AI legga i documenti di certificazione caricati dal fornitore e precompili il questionario. Fai clic su <span class="btn-label">&#9889; Compila automaticamente dalle Certificazioni</span> nella pagina della valutazione.</p>
    <figure class="doc-figure">
        <img src="app/docs/assessment-ai-autofill.png" alt="The Auto-Fill from Certifications button on a vendor assessment" loading="lazy">
        <figcaption><strong>Compilazione automatica dalle Certificazioni.</strong> Con un provider AI configurato, il pulsante appare accanto a <strong>Scarica il modulo da compilare (PDF)</strong>, <strong>Scarica il modulo da compilare (Excel)</strong> e <strong>Importa Valutazione Completata</strong>. Legge i documenti di certificazione correnti del fornitore e compila le domande a cui quei documenti rispondono.</figcaption>
    </figure>
    <p>Quando fai clic su di esso ti viene ricordato: <em>&ldquo;Questo analizzerà i documenti di certificazione del fornitore e precompilerà le domande senza risposta. Le risposte esistenti non verranno modificate.&rdquo;</em> L'AI lavora quindi attraverso i certificati del fornitore e riporta, ad esempio, <em>&ldquo;Compilate 12 delle 30 domande applicabili.&rdquo;</em> Alcune cose da sapere:</p>
    <ul>
        <li><strong>Vengono usati solo i certificati correnti.</strong> Legge i documenti caricati dal fornitore il cui tipo è <em>Certificazione</em> e che sono <strong>attivi e non scaduti</strong> (documenti PDF, CSV, Excel e HTML; gli ultimi più recenti). Un certificato scaduto o sostituito viene ignorato.</li>
        <li><strong>Un questionario CCPA può leggere anche la policy pubblicata.</strong> Inserire l'<em>URL della policy CCPA</em> accanto al pulsante, oppure allegare una pagina salvata dal browser come HTML, un PDF o un file CSV. Ogni file viene prima controllato contro i virus. Possono farlo sia Cyber TPRM sia l'ufficio legale; quando è l'ufficio legale ad avviare la compilazione automatica, vengono letti solo la pagina e i file allegati, non i certificati del fornitore. Se il sito web rifiuta la visita di questo server e il provider di IA è Anthropic, viene usato il lettore di pagine del provider stesso. Le risposte che la policy lascia solo intendere vengono elencate per la verifica.</li>
        <li><strong>Compila solo gli spazi vuoti.</strong> Le domande a cui hai già risposto vengono lasciate intatte, e non sovrascrive mai una risposta esistente.</li>
        <li><strong>Risponde solo in base a ciò che i documenti dicono effettivamente.</strong> All'AI viene indicato di non indovinare; qualsiasi cosa che non possa supportare con sicurezza dai documenti viene lasciata senza risposta perché una persona la completi.</li>
        <li><strong>Rimani tu al controllo.</strong> Le risposte compilate vengono salvate e la pagina si ricarica mostrandole, così puoi rivedere e modificare qualsiasi risposta prima che la valutazione venga inviata.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Chi può usarlo, e quando appare.</strong> Il pulsante è mostrato agli utenti <strong>Administrator</strong> e <strong>Cyber TPRM</strong> quando un provider AI è abilitato e il fornitore ha almeno un documento di certificazione corrente registrato. In un questionario che chiede l'indirizzo della pagina della policy del fornitore, come quello CCPA, l'AI può leggere anche quella pagina, quindi non serve alcun certificato e il pulsante è disponibile anche per gli utenti <strong>Legal</strong>. È nascosto sulle valutazioni completate.
    </div>
</div>

<div class="doc-section" id="tprm-action-plan">
    <h2>Piano d'Azione Fornitore</h2>
    <p>La scheda <strong>Piano d'Azione</strong> nella pagina di un fornitore consente al team cyber di pianificare lavoro di follow-up per quel fornitore &mdash; contattare il fornitore, inviare un'altra valutazione, forzare una revisione annuale &mdash; con una data di scadenza, responsabili e un insieme di note di stato. Un job giornaliero attiva ogni azione all'arrivo della sua data e la trasforma in un'attività da fare monitorata.</p>
    <p>Apri un fornitore da <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Stakeholder</span> &rarr; <span class="menu-label">Onboarding Fornitori</span>, quindi fai clic sulla scheda <strong>Piano d'azione</strong>. La scheda è disponibile agli utenti <strong>Administrator</strong> e <strong>Cyber TPRM</strong>.</p>

    <h3>Pianificare un'azione</h3>
    <ol class="steps">
        <li>Nella scheda <strong>Piano d'Azione</strong>, fai clic su <span class="btn-label">+ Crea Azione</span>.</li>
        <li>Scegli l'<span class="field-label">Azione</span>: <strong>Contatta Fornitore</strong>, <strong>Contatta Stakeholder</strong>, <strong>Invia Valutazione</strong> o <strong>Forza Revisione Annuale</strong>. (Se scegli <strong>Invia Valutazione</strong>, appare un selettore <span class="field-label">Valutazione del Fornitore</span> così puoi scegliere quale template inviare.)</li>
        <li>Imposta la <span class="field-label">Data di Scadenza</span> &mdash; il giorno in cui l'azione dovrebbe attivarsi.</li>
        <li>Sotto <span class="field-label">Assegna a (Cyber TPRM)</span>, seleziona uno o più responsabili Cyber TPRM. (Se non ce ne sono, l'azione ricade sullo stakeholder del fornitore.)</li>
        <li>Facoltativamente seleziona <span class="field-label">Invia un'email agli individui assegnati quando questa azione si attiva</span>, e usa <span class="field-label">Indirizzi email di notifica</span> per inviare invece a indirizzi specifici &mdash; separati da virgole. Lascialo vuoto per usare le email degli account degli assegnatari.</li>
        <li>Scrivi una <span class="field-label">Descrizione</span> (viene riportata nell'attività da fare che viene creata), poi fai clic su <span class="btn-label">Crea Azione</span>.</li>
    </ol>

    <h3>Cosa succede quando un'azione si attiva</h3>
    <p>Ogni azione si attiva una volta, alla o dopo la sua data di scadenza. L'attivazione crea un <strong>To-Do Cyber</strong> collegato che rimanda a questa scheda Piano d'Azione, esegue l'azione (per <strong>Invia Valutazione</strong> invia via email al fornitore il questionario; per <strong>Forza Revisione Annuale</strong> contrassegna la revisione annuale come dovuta) e &mdash; se lo hai abilitato &mdash; invia via email ai responsabili o agli indirizzi che hai elencato.</p>

    <h3>Stati delle azioni</h3>
    <p>Un'azione passa attraverso questi stati:</p>
    <p><span class="status-label">In attesa</span> &rarr; <span class="status-label">In Corso</span> (impostato automaticamente quando si attiva) &rarr; <span class="status-label">Completata</span>, oppure <span class="status-label">Problema</span> se qualcosa è andato storto durante l'attivazione, o <span class="status-label">Annullata</span> se la annulli prima che si attivi. Puoi cambiare lo stato tu stesso in qualsiasi momento; il job giornaliero non sovrascrive mai uno stato che hai impostato.</p>

    <h3>Note di stato</h3>
    <p>Apri un'azione per aggiungere <strong>Note di Stato</strong> datate man mano che il lavoro procede. Digita una nota e fai clic su <span class="btn-label">Aggiungi Nota</span>. Puoi modificare o eliminare le tue note; gli amministratori possono modificare o eliminare quelle di chiunque. Ogni creazione, modifica ed eliminazione viene registrata nel log di audit.</p>

    <div class="callout callout-info">
        <strong>Il job &ldquo;Vendor Remediation Schedule&rdquo;.</strong> Il job giornaliero che attiva le azioni dovute si chiama <strong>Vendor Remediation Schedule</strong> e viene eseguito ogni giorno alle <strong>7:00</strong> per impostazione predefinita. Gli amministratori possono abilitarlo, disabilitarlo o ripianificarlo nella pagina <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>. Se è stato disattivato, recupera il ritardo la volta successiva che viene eseguito, attivando tutto ciò che è diventato dovuto nel frattempo.
    </div>
</div>

<div class="doc-section" id="alternate-stakeholders">
    <h2>Stakeholder Alternativo</h2>
    <p>Uno <strong>stakeholder alternativo</strong> sostituisce lo stakeholder di un fornitore, per esempio durante le ferie.</p>

    <h3>Cosa può fare uno stakeholder alternativo</h3>
    <p>Sui fornitori a cui è collegato, uno stakeholder alternativo può fare ciò che può fare lo stakeholder: vedere e modificare il fornitore, lavorare su valutazioni, note e casi e completare la revisione annuale. Riceve gli stessi promemoria. Uno stakeholder alternativo <strong>non può</strong>:</p>
    <ul>
        <li>Riassegnare il fornitore a un altro stakeholder</li>
        <li>Passare il fornitore a un'altra persona nella revisione annuale</li>
        <li>Aggiungere o rimuovere stakeholder alternativi</li>
        <li>Aprire i file della scheda Documenti del fornitore</li>
    </ul>

    <h3>Assegnazione di uno stakeholder alternativo</h3>
    <ol class="steps">
        <li>Apri la pagina del fornitore e fai clic su <span class="btn-label">Alternativi</span>.</li>
        <li>Nella finestra <strong>Stakeholder alternativi</strong>, cerca l'utente per nome o email.</li>
        <li>Fai clic su <span class="btn-label">Aggiungi alternativo</span>. Un fornitore può averne più di uno e li rimuovi nella stessa finestra.</li>
    </ol>

    <h3>Copie della valutazione per gli stakeholder alternativi</h3>
    <p>Gli stakeholder alternativi possono ricevere una copia dell'email della valutazione, con una casella di controllo per persona. Vedi <a href="#assessment-stakeholder-copy">Invio della valutazione allo stakeholder</a>.</p>
</div>

<div class="doc-section" id="tprm-srs">
    <h2>Punteggio SRS (valutazioni di sicurezza)</h2>
    <p>Il punteggio SRS assegna a ogni fornitore un punteggio di sicurezza automatico ed esterno basato su configurazione DNS, SSL/TLS, sicurezza delle email (SPF, DKIM, DMARC), porte aperte e altri indicatori tecnici. Vai in <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Moduli</span> &rarr; <span class="menu-label">Punteggio SRS</span> per vedere il punteggio di ogni fornitore, cercare un CVE o ricalcolare il punteggio di un fornitore.</p><p>Quando una fonte di valutazione come UpGuard viene disattivata, il punteggio che ha lasciato viene rimosso da un fornitore alla sua valutazione successiva. I punteggi passati restano per il report di conformità.</p><p><strong>Quanto è stato controllato.</strong> La scansione esterna mostra quale parte dei controlli è stato possibile eseguire. Per un voto serve almeno l'80%, secondo i pesi impostati in <span class="menu-label">Admin</span>. Con meno, il fornitore mostra <em>Prove insufficienti</em>: nessun voto, nessuna luce verde e nulla entra nel punteggio combinato o in un'analisi FAIR. Succede quando un dominio risponde solo per la posta. La luce non è mai verde finché è aperta una vulnerabilità critica; verificala o concedi una deroga se non si applica. Se un fornitore ha più domini, quello principale deve raggiungere l'80%; la scheda mostra la quota di ciascuno. Un amministratore può contrassegnare altri domini come critici per il business nella pagina del punteggio: finché un dominio simile non è stato controllato abbastanza, la luce non è verde. I controlli email contano solo per un dominio che riceve email (ha un record MX): lì, un record SPF o DMARC mancante abbassa il punteggio. Per qualsiasi altro dominio l'area email non si applica e viene esclusa.</p>
    <p>Un amministratore sceglie la provenienza dei punteggi in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SRS</span>. È attiva una sola fonte di valutazione alla volta: <strong>UpGuard</strong> (predefinita), <strong>Bitsight</strong>, <strong>SecurityScorecard</strong> o <strong>Black Kite</strong>, ciascuna con la propria scheda e il tuo account presso quella società. <strong>Shodan</strong> può essere usato in aggiunta. I punteggi dei fornitori vengono ricalcolati secondo una pianificazione che dipende dal loro livello. Ogni fonte ha la propria scala: quando passi a un'altra, i punteggi attuali vengono rimossi e la nuova fonte valuta di nuovo ogni fornitore; la cronologia datata conserva quelli precedenti.</p>
</div>

<div class="doc-section" id="tprm-fair">
    <h2>Analisi FAIR</h2>
    <p><strong>FAIR</strong> (Factor Analysis of Information Risk) è un modello di rischio quantitativo che stima la probabile perdita finanziaria derivante da un evento di sicurezza che coinvolge un fornitore.</p>
    <p>Vai su <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Moduli</span> &rarr; <span class="menu-label">Analisi FAIR</span> per creare e visualizzare le analisi.</p><p>La dashboard mostra la perdita annua attesa dei fornitori attivi (approvati), su una riga separata quella dei fornitori ancora in valutazione, la distribuzione di ogni gruppo per livello di rischio e l'ultima analisi di ciascuno. Una nota sui controlli conta solo se dice chiaramente che un controllo esiste o manca; la pagina del risultato elenca le note conteggiate. Se l'impatto sul business resta vuoto, un'interruzione conta come $0. Un fornitore che non conserva record, non condivide dati e ha un impatto inferiore a $10,000 è limitato a $1,000 l'anno. Un risultato vecchio limitato a $1,000 anche se il fornitore conserva record lo segnala: aprilo e invialo di nuovo. La cifra è una stima puntuale, non una simulazione. Il massimale assicurativo del fornitore è mostrato per confronto e non modifica la perdita; la copertura suggerita è un incidente grave o 3 volte la perdita annua, il maggiore dei due, arrotondato per eccesso a un massimale abituale. Un contratto può richiedere un altro importo. Se la dashboard elenca analisi da inviare di nuovo, la loro cifra è stata salvata con una regola precedente. Per inviare servono tutti e tre i numeri di record; inserisci 0 solo se il fornitore non ne detiene. Un certificato ISO 27001 riduce la cifra solo fino alla sua scadenza; senza data non conta finché la data non viene aggiunta. Le risposte provengono da tutti i questionari completati del fornitore, dal più recente. Ogni salvataggio viene conservato: la pagina del risultato elenca le versioni con le loro cifre. L'<strong>analisi assistita</strong>, se un amministratore l'ha attivata, permette all'IA di spiegare le cifre calcolate ed elencare cosa verificare. Non imposta né modifica mai una cifra. Amministratori, Cyber TPRM e Legal vedono il totale di tutta l'azienda e le analisi di tutti sui fornitori registrati; gli altri vedono le proprie. Solo l'autore modifica un'analisi. Per usare un voto diverso da quello dato dai punteggi del fornitore, indica un motivo; viene salvato con il tuo nome e mostrato nella pagina del risultato.</p><p>Il modulo chiede se i tuoi dati sono condivisi con il fornitore. Il limite annuo di $1.000 per un fornitore senza i tuoi dati vale solo dopo un No chiaro. La valutazione esterna conta una sola volta, nel punteggio di sicurezza.</p><p>Il calcolo chiede invece di supporre. Senza record e senza <span class="field-label">Business Impact</span> viene richiesto (0 è una risposta valida). Solo un <em>No</em> chiaro alla domanda sulla condivisione vale come no. Quando una nota cita un controllo e anche un'eccezione ("MFA enforced; no MFA for payroll"), il controllo non riduce nulla e la pagina del risultato mostra entrambe le parti, così da poter chiarire. Un certificato ISO 27001 conta dal primo all'ultimo giorno, a meno che il suo documento indichi che non copre il servizio usato. La pagina del risultato mostra anche la perdita annua prima delle regole della vostra organizzazione, come quella per il livello del fornitore, e l'elenco delle versioni salvate mostra di quanto ogni salvataggio ha cambiato l'importo.</p><p><strong>Confermare un certificato.</strong> Un certificato ISO 27001 riduce una cifra solo dopo che Cyber TPRM o un amministratore lo ha aperto e confermato nella scheda Documenti del fornitore. Se in seguito cambiano le date o il file, va confermato di nuovo. Indica che un certificato esiste, non come funzionano i singoli controlli. Se il punteggio di sicurezza è vuoto, si usa il voto dei punteggi del fornitore; se non ne ha, viene richiesto. Uno scenario di perdita calcolato per una data passata usa le risposte com'erano in quella data, oppure indica che non sono più note. Una valutazione di una fonte disattivata oggi non conta. Cyber TPRM e gli amministratori possono anche selezionare la casella nel modulo; per gli altri conta solo con un certificato confermato.</p>
    <p><strong>Gli scenari di perdita</strong> sono un altro modo di vedere il rischio, accanto all'analisi qui sopra, di cui non cambiano le cifre. Sono disattivati finché un amministratore non li attiva in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni predefinite FAIR</span>. Dopo, amministratori, Cyber TPRM e Legale trovano <span class="menu-label">Scenari di perdita</span> in <span class="menu-label">Moduli</span>.</p><p>Uno scenario indica un servizio, una cosa che potrebbe accadere, quanto spesso accade e quanto costa ogni evento. Non esiste un tasso predefinito: lo si inserisce indicandone la fonte. La pagina calcola molti anni simulati e mostra la media, la probabilità di una perdita e il costo degli anni peggiori. Ogni modifica è una nuova versione. Amministratori e Cyber TPRM approvano una versione con un motivo; fino ad allora è indicata come prova.</p><p>Se il tasso dipende dalla qualità dei controlli del fornitore, la pagina delle prove mostra che cosa dicono questionari, certificati, valutazioni e verifiche proprie, che cosa conta e perché il resto non conta. I riscontri che si contraddicono non contano a favore finché qualcuno non decide.</p><p>Scegliere più scenari per vederli insieme: un'interruzione che colpisce più fornitori conta allora una volta sola. Le proprie assicurazioni e i propri contratti possono essere sottratti dal risultato. L'assicurazione di un fornitore non viene mai contata, perché paga il fornitore.</p>
    <p>Le <strong>bozze</strong> non compaiono nella dashboard FAIR; si trovano nei report con il filtro delle bozze. Una bozza mai completata viene eliminata dopo 5 giorni senza modifiche (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>, FAIR Draft Cleanup). Un'analisi già completata in precedenza viene conservata.</p>
    <p><strong>Un'analisi per fornitore.</strong> Se si avvia un'analisi per un fornitore che ne ha già una, si apre quella, e un'importazione o un questionario completato la aggiorna. Possono modificarla l'autore, gli amministratori e Cyber TPRM; Legal può modificare solo le proprie. Ogni risultato inviato resta nella cronologia della pagina del risultato, con chi l'ha salvato. Una bozza di modifiche non tocca il risultato completato, che resta in uso fino all'invio della bozza. I fornitori che hanno ancora più analisi sono elencati per gli amministratori nella dashboard FAIR; loro scelgono quale conservare e le altre passano nella sua cronologia.</p>
</div>

<div class="doc-section" id="tprm-fourth-party">
    <h2>Rischio di Quarte Parti</h2>
    <p>Monitora i fornitori da cui dipendono <em>i tuoi fornitori</em>. Se il tuo provider cloud utilizza un subappaltatore per l'archiviazione dei dati, questo è un rischio di quarta parte. Dalla barra laterale puoi aprire <span class="menu-label">Rischio di Quarte Parti</span> (concentrazione tecnologica), <span class="menu-label">Ricerca CVE</span> e <span class="menu-label">Subprocessori</span>. È disponibile per gli amministratori e gli utenti Cyber TPRM; gli auditor possono visualizzare ma non agire.</p>

    <h3>Esonerare un CVE per un fornitore</h3>
    <p>Se un CVE non riguarda un fornitore, aprire <span class="menu-label">Ricerca CVE</span>, trovarlo e fare clic sull'icona di esonero nella colonna dello stato. Inserire un motivo e confermare. Il CVE non conta più nel punteggio di quel fornitore e non compare nelle sue pagine e nei suoi report. Il rilievo viene conservato: fare clic sulla X accanto all'etichetta di esonero per rimuoverlo e il CVE torna a contare. Entrambe le azioni sono scritte nel registro di audit con utente, fornitore, CVE e motivo.</p>

    <h3>Concentrazione dei subprocessori</h3>
    <p>Apri <span class="menu-label">Subprocessori</span> per vedere la visualizzazione <strong>Concentrazione dei Subprocessori</strong>: ogni subprocessore che i tuoi fornitori hanno dichiarato, e quanti dei tuoi fornitori usano ciascuno. Un subprocessore condiviso tra più fornitori viene evidenziato &mdash; quella dipendenza condivisa è un rischio di concentrazione della catena di approvvigionamento. (I subprocessori vengono aggiunti a un fornitore dalla pagina di dettaglio di quel fornitore.)</p>
    <p>Per aggiungerne molti in una volta, apri la scheda dei subprocessor del fornitore e fai clic su <span class="btn-label">Importa CSV</span>. La finestra offre un modello CSV con le colonne Subprocessor name, Domain e Description. Un subprocessor il cui dominio è già noto viene collegato al fornitore invece di essere aggiunto di nuovo, e il risultato elenca ogni riga.</p>

    <h3>Trovare le quarte parti nel DNS pubblico</h3>
    <p>I record DNS pubblici di un fornitore mostrano molti dei servizi che usa, come posta, help desk o single sign-on. Un amministratore attiva il job <strong>Fourth Party Discovery</strong> in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>. Controlla ogni fornitore una volta alla settimana e invia solo richieste DNS; i fornitori non vengono contattati. <span class="menu-label">Subincaricati</span> &rarr; <span class="menu-label">Visti nel DNS</span> elenca poi i servizi con i relativi record. Fai clic su <span class="btn-label">Aggiungi ai subprocessor</span> o <span class="btn-label">Scarta</span>; un'azienda già registrata viene riutilizzata, non aggiunta due volte. Un risultato è un indizio, non una prova, e non modifica alcun punteggio.</p>
    <p>L'elenco <span class="menu-label">Attività Cyber</span> segnala quando c'è qualcosa da esaminare: un elemento per tutto ciò che il primo giro ha trovato presso i fornitori di livello 1 e, in seguito, uno per ogni fornitore di livello 1 che inizia a usare un nuovo servizio. L'elemento scompare quando tutti i risultati sono aggiunti o scartati. Il numero accanto a <span class="menu-label">Subincaricati</span> conta i fornitori di ogni livello ancora in attesa. I risultati da decidere compaiono anche nella scheda <span class="menu-label">Subprocessor</span> del fornitore.</p>

    <h3>Invia una valutazione a tutti coloro che usano un subprocessore</h3>
    <p>Quando un subprocessore concentra il rischio, puoi indagare i fornitori che ne dipendono in un'unica azione:</p>
    <ol class="steps">
        <li>Nell'elenco Subprocessori, fai clic su <span class="btn-label">Invia Valutazione</span> nella riga di quel subprocessore.</li>
        <li>Nel selettore dei fornitori, scegli quali dei fornitori che usano quel subprocessore devono ricevere la valutazione (o <span class="field-label">Seleziona Tutti i Visibili</span>), poi continua.</li>
        <li>Scegli un <span class="field-label">Template di Valutazione</span> e una finestra <span class="field-label">Scade Tra</span> (14, 30, 60 o 90 giorni), poi fai clic su <span class="btn-label">Assegna Valutazione</span>.</li>
    </ol>
    <p>A ogni fornitore selezionato viene inviato via email il questionario (una richiesta di informazioni), e un promemoria viene monitorato in modo che i follow-up partano automaticamente. I fornitori senza email registrata vengono saltati, e qualsiasi invio fallito viene ritentato dal job dei promemoria. Lo stesso flusso <strong>Assegna Valutazione</strong> è disponibile dalle visualizzazioni di concentrazione tecnologica e CVE.</p>
</div>

<div class="doc-section" id="tprm-shadow-saas">
    <h2>Scoperta Shadow SaaS</h2>
    <p>Individua le applicazioni SaaS usate nell'organizzazione che potrebbero non essere state formalmente approvate o valutate. Vai in <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Moduli</span> &rarr; <span class="menu-label">Shadow SaaS</span>. L'elenco può essere popolato automaticamente dall'integrazione <a href="#shadow-saas-grip">Grip</a> o <a href="#shadow-saas-hero">Hero</a>, e le app non autorizzate possono essere bloccate in <a href="#zscaler">Zscaler</a>.</p>
    <p>Con Grip connesso, Shadow SaaS diventa un gruppo con queste pagine: <span class="menu-label">Applicazioni</span>, <span class="menu-label">Nuove</span>, <span class="menu-label">Sicurezza IA</span>, <span class="menu-label">Postura</span>, <span class="menu-label">Rilevamento e risposta alle minacce all'identità</span> e <span class="menu-label">Richieste</span>.</p>
</div>

<div class="doc-section" id="shadow-saas-requests">
    <h2>Metodo di Richiesta Shadow SaaS</h2>
    <p>Quando trovi un'app che nessuno ha approvato, puoi chiedere alle persone che la usano a cosa serve loro. Il <span class="field-label">Metodo di richiesta Shadow SaaS</span> stabilisce come: tramite <strong>Grip</strong> oppure con le email di richiesta di <strong>FairTPRM</strong> descritte qui.</p>
    <h3>Configurazione (amministratori)</h3>
    <ol class="steps">
        <li>In <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, imposta <span class="field-label">Metodo di richiesta Shadow SaaS</span> su <strong>FairTPRM</strong> e fai clic su <span class="btn-label">Salva metodo di richiesta</span>.</li>
        <li>In <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni email</span>, apri la scheda <strong>Shadow SaaS</strong>. Indica chi viene informato quando un modulo torna compilato, per quanti giorni è valido un link e le scelte offerte nell'email (fino a 4 pulsanti). Per impostazione predefinita sono Uso personale e Uso aziendale. Ogni pulsante apre un modulo del Generatore di modelli.</li>
    </ol>
    <h3>Invio di una richiesta</h3>
    <ol class="steps">
        <li>Apri <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Moduli</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Richieste</span> e fai clic su <span class="btn-label">Nuova richiesta</span>.</li>
        <li>Scegli l'applicazione, inserisci gli indirizzi email delle persone che la usano e, se vuoi, aggiungi una nota. Fai clic su <span class="btn-label">Invia richiesta</span>.</li>
        <li>Ogni persona riceve un proprio link a scadenza e indica come usa l'app. Un modulo di tipo User Request termina con un'attestazione firmata; un modulo di onboarding avvia l'onboarding del fornitore per l'app.</li>
    </ol>
    <h3>La decisione</h3>
    <p>Filtra l'elenco per <span class="field-label">In attesa di revisione</span>, <span class="field-label">In attesa dell'utente</span>, <span class="field-label">Approvata</span>, <span class="field-label">Respinte</span> o <span class="field-label">Chiusi</span> e apri una richiesta per decidere:</p>
    <ul>
        <li><span class="btn-label">Approva</span> o <span class="btn-label">Approva e integra</span>, che crea anche un fornitore in bozza a partire dall'app.</li>
        <li><span class="btn-label">Rifiuta</span>. Una decisione può essere annullata in seguito, indicando un motivo.</li>
        <li><span class="btn-label">Annulla</span> una richiesta a cui nessuno ha risposto; il relativo link smette di funzionare. Gli amministratori possono anche eliminare una richiesta.</li>
    </ul>
</div>

<div class="doc-section" id="shadow-saas-privacy-alerts">
    <h2>Avvisi sulla Privacy Shadow SaaS</h2>
    <p>Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni email</span> e apri la scheda <strong>Shadow SaaS</strong> per configurare gli avvisi di aumento del rischio per la privacy.</p>
    <p>Quando abilitato, una notifica email viene inviata a un elenco di destinatari ogni volta che la valutazione del rischio per la privacy di un'applicazione aumenta. Puoi scegliere:</p>
    <ul>
        <li><strong>Qualsiasi aumento</strong> -- avvisa quando la valutazione aumenta (es. da Basso a Medio, o da Medio ad Alto).</li>
        <li><strong>Solo ad Alto</strong> -- avvisa solo quando la valutazione raggiunge Alto.</li>
    </ul>
    <p>I destinatari vengono inseriti come elenco separato da virgole di indirizzi email. Questo &egrave; utile per i team di sicurezza che desiderano una notifica proattiva quando il rischio per la privacy di un'app Shadow SaaS peggiora.</p>
</div>



<!-- ================================================================
     VENDOR ONBOARDING & PROCUREMENT
     ================================================================ -->
<div class="doc-section" id="onboarding-workflow">
    <h2>Onboarding dei Fornitori &amp; Onboarding Procurement</h2>
    <p>Una <strong>richiesta di onboarding fornitore</strong> è il modo in cui un nuovo fornitore entra nella piattaforma. Passa attraverso una serie di <strong>stati</strong> dalla prima bozza alla decisione finale. Prima che il team cyber esamini un fornitore, il fornitore deve essere prima <strong>inserito attraverso il tuo processo di procurement</strong> e avere un <strong>ID Fornitore (VID)</strong> valido. Questa sezione spiega perché e come funziona esattamente.</p>

    <h3>Il percorso di onboarding (stati)</h3>
    <table class="doc-table">
        <tr><th>Stato</th><th>Cosa significa</th></tr>
        <tr><td><span class="status-label">Bozza</span></td><td>La richiesta è in fase di compilazione. Non è ancora stata inviata per la revisione.</td></tr>
        <tr><td><span class="status-label">Inviata</span></td><td>La richiesta ha superato i controlli di invio ed è stata inviata al team cyber.</td></tr>
        <tr><td><span class="status-label">In Revisione</span></td><td>Il team cyber sta esaminando il fornitore.</td></tr>
        <tr><td><span class="status-label">Revisione AI</span></td><td>I servizi del fornitore usano AI e si trova nella fase dedicata di revisione AI (vedi <a href="#ai-review">Revisione AI</a>).</td></tr>
        <tr><td><span class="status-label">Valutazione</span></td><td>Il fornitore è in fase di prova o valutazione.</td></tr>
        <tr><td><span class="status-label">Approvato</span></td><td>Il fornitore è stato approvato e inserito.</td></tr>
        <tr><td><span class="status-label">Rifiutato</span></td><td>Il fornitore non è stato approvato.</td></tr>
        <tr><td><span class="status-label">Inattivo</span></td><td>Il fornitore non è più attivo.</td></tr>
    </table>

    <h3>Trovare le richieste del tuo fornitore</h3>
    <p>Vai su <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Stakeholder</span> &rarr; <span class="menu-label">Onboarding Fornitore</span>. Vedrai un elenco ricercabile di fornitori con il loro stato e le azioni rapide. Le colonne e le azioni dipendono dal tuo ruolo: ad esempio, Procurement non vede le colonne del tier e del punteggio di sicurezza e ha solo Visualizza. Usa i filtri in cima (ad esempio <strong>Tutti</strong>, <strong>Approvati</strong>, <strong>In Revisione</strong>) per restringere l'elenco. Usa <span class="btn-label">+ Nuova Richiesta</span> per avviare un nuovo fornitore.</p>
    <figure class="doc-figure">
        <img src="app/docs/vendor-onboarding-list.png" alt="Vendor Onboarding Requests list" loading="lazy">
        <figcaption><strong>Elenco Onboarding Fornitore.</strong> Ricerca, filtri e azioni per fornitore. Il filtro <strong>In Revisione</strong> è una visualizzazione singola che combina sia i fornitori <em>In Revisione</em> che quelli in <em>Revisione AI</em>.</figcaption>
    </figure>

    <h3 id="procurement-onboarding">Le due cose di cui ogni fornitore ha bisogno prima della revisione</h3>
    <p>Apri un fornitore e guarda la scheda <strong>Informazioni Fornitore</strong>. Due campi controllano se il fornitore può essere inviato per la revisione cyber:</p>
    <ul>
        <li><strong>Onboarding Procurement</strong> &mdash; un campo Sì/No che risponde alla domanda <em>"Questo fornitore ha completato l'Onboarding Procurement?"</em> Deve essere impostato su <strong>Sì</strong>.</li>
        <li><strong>ID Fornitore (VID)</strong> &mdash; l'identificatore da 4&ndash;8 cifre assegnato al fornitore dal tuo sistema di procurement. Deve essere un numero valido di 4&ndash;8 cifre.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/vendor-info-card.png" alt="Vendor Information card showing Procurement Onboarding and Vendor ID fields" loading="lazy">
        <figcaption><strong>Riquadro Informazioni sul fornitore.</strong> Il <strong>Vendor ID (VID)</strong> e il campo dell'onboarding dell'approvvigionamento devono essere entrambi compilati prima che il fornitore possa essere inviato. <em>Nota:</em> un modello di una versione precedente può ancora chiamare questo campo <strong>"VSU Onboarded"</strong>; è lo stesso campo.</figcaption>
    </figure>

    <h3>Invio di un fornitore per la revisione</h3>
    <ol class="steps">
        <li>Apri il fornitore dall'elenco <span class="menu-label">Onboarding Fornitore</span> (la richiesta deve essere in stato <strong>Bozza</strong>).</li>
        <li>Nella scheda <strong>Informazioni Fornitore</strong>, imposta <span class="field-label">Onboarding Procurement</span> su <strong>Sì</strong> e inserisci un <span class="field-label">ID Fornitore (VID)</span> valido (4&ndash;8 cifre). Salva le modifiche. Gli utenti Procurement possono impostare entrambi i campi.</li>
        <li>Fai clic su <span class="btn-label">Invia per Revisione</span>. Ti verrà chiesto di confermare: <em>"Inviare questo fornitore per la revisione? Il fornitore deve avere un VID valido ed essere inserito presso VSU."</em> Questo vale per il pulsante nella pagina del fornitore. Una richiesta inviata con il modulo di onboarding non richiede nessuno dei due, perché un nuovo fornitore viene di solito valutato prima che l'ufficio acquisti possa creare il suo ID fornitore.</li>
        <li>Se entrambi i controlli sono superati, lo stato cambia in <strong>Inviato</strong>; il team cyber vede il fornitore come inviato. Non viene spedita alcuna email.</li>
    </ol>
    <div class="callout callout-danger">
        <strong>Se l'invio è bloccato,</strong> vedrai uno di questi messaggi:
        <ul style="margin:8px 0 0;">
            <li>"Impossibile inviare: il fornitore deve essere inserito presso VSU prima dell'invio. Completa la valutazione di onboarding con i dettagli VSU." &rarr; imposta <strong>Onboarding Procurement</strong> su <strong>Sì</strong>.</li>
            <li>"Impossibile inviare: è richiesto un ID Fornitore (VID) valido (4-8 cifre). Completa la valutazione di onboarding con l'ID Fornitore VSU." &rarr; inserisci un <strong>ID Fornitore</strong> valido di 4&ndash;8 cifre.</li>
        </ul>
        Vedi <a href="#troubleshooting">Risoluzione dei Problemi</a> per capire perché esiste questa regola.
    </div>
</div>

<div class="doc-section" id="custom-onboarding">
    <h2>Campi di Onboarding Personalizzati &amp; la Scheda Dati Personalizzati</h2>
    <p>I campi standard del fornitore (nome, dominio, livello, partita IVA e così via) coprono la maggior parte delle esigenze, ma ogni organizzazione tiene traccia di qualcosa in più. Un modello di onboarding può definire <strong>campi personalizzati</strong> che non hanno una colonna standard del fornitore. I loro valori vengono raccolti per ogni fornitore e mostrati nella scheda <strong>Dati personalizzati</strong> del fornitore.</p>

    <h3>Dove risiedono i valori personalizzati: la scheda Dati Personalizzati</h3>
    <p>Apri un fornitore da <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Stakeholder</span> &rarr; <span class="menu-label">Onboarding Fornitori</span>. Accanto alle altre schede del fornitore si trova una scheda <strong>Dati personalizzati</strong>. Contiene sempre il referente del questionario ed elenca anche i valori dei campi personalizzati del fornitore, quando il modello di onboarding ne definisce, con il numero di valori registrati. Apporta le modifiche e fai clic sul pulsante di salvataggio nella scheda. I campi sono raggruppati per sezione del modello. Gli utenti autorizzati a vedere un campo ma non a modificarlo lo vedono contrassegnato come <em>(sola visualizzazione)</em>.</p>

    <h3>Definire un campo personalizzato (amministratori)</h3>
    <p>Un campo personalizzato è semplicemente una domanda su un template di categoria <strong>Onboarding</strong> il cui <span class="field-label">Nome Campo</span> è uno che <em>non</em> è una colonna fornitore integrata. Ci sono due passaggi, entrambi nel Portale Admin:</p>
    <ol class="steps">
        <li><strong>Registra il nome del campo.</strong> Vai su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Riferimento Campi</span>, fai clic su <span class="btn-label">+ Aggiungi Campo</span> e aggiungi il tuo campo personalizzato (lettere minuscole, numeri e trattini bassi; es. <code>data_residency_region</code>). Scegli un tipo di colonna (testo, numero, data, ecc.) e la categoria <span class="field-label">Onboarding</span>.</li>
        <li><strong>Aggiungi una domanda che vi mappa.</strong> In <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Generatore di Template</span>, apri il tuo template di onboarding, aggiungi una domanda e imposta il suo <span class="field-label">Nome Campo</span> sul campo che hai appena registrato. Vedi <a href="#admin-templates">Generatore di Template di Valutazione</a>.</li>
    </ol>

    <h3>Nuovi tipi di campo per risposte più ricche</h3>
    <p>Oltre ai tipi esistenti testo, numero, data, menu a discesa e radio, le domande (personalizzate o standard) possono ora usare:</p>
    <table class="doc-table">
        <tr><th>Tipo</th><th>Cosa vede il fornitore</th></tr>
        <tr><td><strong>Caselle di controllo</strong></td><td>Un elenco a selezione multipla &mdash; spunta ogni opzione applicabile.</td></tr>
        <tr><td><strong>Gruppo di Pulsanti (Multi)</strong></td><td>La stessa selezione multipla, mostrata come una riga di pulsanti di attivazione.</td></tr>
        <tr><td><strong>Telefono</strong></td><td>Un numero di telefono con selettore prefisso internazionale &amp; bandiera (vedi <a href="#question-types">Tipi di Domanda Telefono &amp; VAT</a>).</td></tr>
        <tr><td><strong>Numero VAT</strong></td><td>Un numero di partita IVA UE con doppia immissione e validazione VIES live (vedi <a href="#question-types">Tipi di Domanda Telefono &amp; VAT</a>).</td></tr>
    </table>
    <p>Le controparti a selezione singola (<strong>Menu a discesa</strong>, <strong>Pulsanti Radio</strong>, <strong>Gruppo di Pulsanti</strong>) sono ancora disponibili. I tipi a selezione multipla richiedono un elenco di <span class="field-label">Opzioni</span> (una per riga).</p>

    <h3>Controllare chi può vedere e modificare un campo (gating basato sui ruoli)</h3>
    <p>Nei template di onboarding, ogni sezione e domanda <strong>personalizzata</strong> porta due controlli di ruolo, così puoi tenere i campi sensibili lontani dalle persone che non dovrebbero vederli:</p>
    <ul>
        <li><span class="field-label">Visibile ai Ruoli</span> &mdash; quali ruoli possono <em>vedere</em> il campo.</li>
        <li><span class="field-label">Ruoli con Visibilità e Modifica</span> &mdash; quali ruoli possono <em>modificarlo</em>.</li>
    </ul>
    <div class="callout callout-info">
        <strong>I campi personalizzati sono privati per impostazione predefinita.</strong> A differenza di una domanda standard, un campo personalizzato è nascosto finché non concedi un ruolo. Finché non viene concesso un ruolo, solo i super amministratori possono vederlo o modificarlo. Un campo che un visualizzatore non è autorizzato a vedere viene escluso dalla scheda Dati Personalizzati, dalla pagina del fornitore, dall'esportazione CSV e dall'API per quella persona. (Questa impostazione predefinita di sola concessione si applica ai campi personalizzati; le domande di onboarding standard non sono mai limitate in questo modo.)
    </div>
    <p>Sia la concessione di una sezione sia la concessione di una domanda devono consentire una persona prima che veda quella domanda, così puoi nascondere un'intera sezione o solo singoli campi al suo interno.</p>

    <h3>Valori personalizzati nelle esportazioni e nell'API</h3>
    <ul>
        <li><strong>Esportazione CSV.</strong> Nell'elenco <span class="menu-label">Onboarding Fornitore</span>, <span class="btn-label">Esporta CSV</span> (amministratori e Cyber TPRM) aggiunge ora una colonna per ogni campo personalizzato, denominata <code>custom:&lt;field_name&gt;</code>, accanto alle colonne standard.</li>
        <li><strong>API REST.</strong> La risposta per singolo fornitore (<code>GET /vendors/{id}</code>) include un array <code>custom_onboarding_data</code>; ogni voce ha <code>field_name</code>, <code>label</code>, <code>value</code>, <code>type</code>, <code>section</code> e <code>template_name</code>.</li>
    </ul>
    <p>Entrambi leggono dallo stesso posto della scheda Dati Personalizzati e rispettano la stessa visibilità basata sui ruoli &mdash; un campo che il chiamante (o il proprietario della chiave API) non può vedere viene lasciato vuoto o omesso.</p>
</div>

<div class="doc-section" id="ai-review">
    <h2>Revisione AI per i Fornitori</h2>
    <p>Alcuni fornitori erogano servizi che usano l'intelligenza artificiale. Questi fornitori possono comportare rischi diversi, per cui uno stato dedicato, <strong>Revisione con IA</strong>, li segue separatamente durante il processo di revisione.</p>

    <h3>Come un fornitore entra in Revisione AI</h3>
    <p>Nella scheda <strong>Informazioni Fornitore</strong> c'è un campo <span class="field-label">I Servizi Utilizzano AI</span>. Quando questo è impostato su <strong>Sì</strong>, un revisore autorizzato (un utente <strong>Cyber TPRM</strong> o <strong>Administrator</strong>) vede un link <span class="btn-label">Forza Revisione AI</span> direttamente sotto quel campo.</p>
    <ol class="steps">
        <li>Apri il fornitore e conferma che <span class="field-label">I Servizi Utilizzano AI</span> sia impostato su <strong>Sì</strong>.</li>
        <li>Fai clic su <span class="btn-label">Forza Revisione AI</span>. Conferma il messaggio: <em>"Forzare questo fornitore in Revisione AI?"</em></li>
        <li>Lo stato del fornitore cambia in <strong>Revisione AI</strong>.</li>
    </ol>
    <div class="callout callout-info">
        <strong>Perché il link potrebbe non apparire?</strong> Il link <strong>Forza Revisione AI</strong> appare solo quando (1) hai il permesso di approvare, (2) <strong>I Servizi Utilizzano AI</strong> è <strong>Sì</strong>, e (3) il fornitore non è già in Revisione AI. Se non è Sì, impostalo prima sul fornitore.
    </div>
    <p>Nella pagina <a href="#procurement-cyber-status">Stato Cyber Procurement</a> e nel filtro <strong>In Revisione</strong> dell'elenco fornitori, i fornitori in <strong>In Revisione</strong> e <strong>Revisione AI</strong> vengono mostrati insieme &mdash; quindi nulla in revisione è mai nascosto solo perché viene revisionato con AI.</p>
</div>

<div class="doc-section" id="procurement-cyber-status">
    <h2>Stato Cyber Procurement</h2>
    <p>La pagina <strong>Stato Cyber</strong> offre al <strong>team di procurement</strong> una visione semplice e sempre aggiornata di quali fornitori il team cyber sta esaminando e qual è l'ultima notizia su ciascuno &mdash; senza bisogno di accedere agli strumenti di sicurezza completi. Il team cyber pubblica aggiornamenti brevi e datati; il procurement li legge qui (e in una email settimanale).</p>
    <p>Aprila da <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Procurement</span> &rarr; <span class="menu-label">Stato Cyber</span>. È disponibile per gli utenti <strong>Procurement</strong>, <strong>Legal</strong>, <strong>Cyber TPRM</strong> e <strong>Administrator</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status.png" alt="Procurement Cyber Status page" loading="lazy">
        <figcaption><strong>Procurement &rarr; Stato Cyber.</strong> Elenca ogni fornitore il cui stato è <em>In Revisione</em> o <em>Revisione AI</em>, con il numero di aggiornamenti e la data dell'ultimo aggiornamento. Quando nessun fornitore è in revisione, la tabella viene sostituita da un messaggio "Nessun fornitore in revisione".</figcaption>
    </figure>

    <h3>Lettura della cronologia degli aggiornamenti di un fornitore</h3>
    <ol class="steps">
        <li>Fai clic sul nome di un fornitore nella tabella <strong>Fornitori in Revisione</strong>.</li>
        <li>Si apre il pannello <strong>Cronologia Aggiornamenti Procurement</strong>, che mostra ogni aggiornamento dal più recente al più vecchio: data e ora, chi l'ha scritto, lo stato del fornitore in quel momento e la nota stessa.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status-updates.png" alt="Procurement Update History for a vendor in review" loading="lazy">
        <figcaption><strong>Cronologia aggiornamenti di un fornitore.</strong> Facendo clic sul nome di un fornitore si apre la sua <strong>Cronologia Aggiornamenti Procurement</strong>. Ogni voce mostra la data e l'ora, l'autore, un badge per lo stato del fornitore quando la nota è stata scritta e la nota del team cyber &mdash; così il procurement può vedere esattamente dove si trova ogni revisione. Le cronologie lunghe vengono paginate con il controllo <em>Mostra per pagina</em>.</figcaption>
    </figure>

    <h3>Per i revisori cyber: pubblicare un aggiornamento al procurement</h3>
    <p>Gli utenti Cyber TPRM e gli admin possono pubblicare un aggiornamento per uno o più fornitori contemporaneamente:</p>
    <ol class="steps">
        <li>Nella pagina <strong>Stato Cyber</strong>, seleziona la casella di controllo accanto a ogni fornitore che vuoi aggiornare.</li>
        <li>Fai clic su <span class="btn-label">Fornisci al Procurement un Aggiornamento</span>.</li>
        <li>Nella finestra <strong>Fornisci al Procurement un Aggiornamento</strong>, digita la tua nota nella casella <span class="field-label">Aggiornamento</span>.</li>
        <li>Facoltativamente usa <span class="field-label">Cambia stato</span> per far avanzare il/i fornitore/i (ad esempio verso <strong>Valutazione</strong>, <strong>Approvato</strong> o <strong>Rifiutato</strong>). Lascia su <em>Mantieni stato attuale</em> per aggiungere solo una nota.</li>
        <li>Fai clic su <span class="btn-label">Salva Aggiornamento</span>. L'aggiornamento viene registrato per ogni fornitore selezionato.</li>
    </ol>

    <h3>L'email digest settimanale del procurement</h3>
    <p>Per tenere informato il procurement senza che nessuno debba accedere, la piattaforma può inviare via email un <strong>digest settimanale</strong> che elenca ogni fornitore in revisione insieme al suo aggiornamento più recente. Per impostazione predefinita viene inviato <strong>ogni lunedì alle 7:00</strong>.</p>
    <ol class="steps">
        <li>Un amministratore va su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni Email</span>, fa clic sulla scheda <strong>Approvvigionamenti</strong> e trova le opzioni di <strong>Digest Aggiornamento Procurement</strong>.</li>
        <li>Imposta <span class="field-label">Abilita riepilogo acquisti</span> su <strong>Abilitato</strong> e inserisci uno o più indirizzi email in <span class="field-label">Destinatari del riepilogo</span> (separati da virgole).</li>
        <li>Fai clic su <span class="btn-label">Salva impostazioni</span>. Puoi anche inviarne uno immediatamente con <span class="btn-label">Invia digest ora</span> per testarlo.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-scheduler.png" alt="Admin Scheduler showing the Procurement Update Digest job" loading="lazy">
        <figcaption><strong>Admin &rarr; Scheduler.</strong> Il job <strong>Digest Aggiornamento Procurement</strong> (verso la fine dell'elenco) viene eseguito settimanalmente. Lo Scheduler è dove gli admin abilitano, disabilitano e pianificano tutti i job automatizzati.</figcaption>
    </figure>
</div>

<!-- ================================================================
     INTEGRATIONS: GRIP, HERO, ZSCALER
     ================================================================ -->
<div class="doc-section" id="shadow-saas-grip">
    <h2>Integrazione Grip Shadow SaaS</h2>
    <p>Per "Shadow SaaS" si intendono le app cloud usate dai dipendenti e mai formalmente approvate. <strong>Grip Security</strong> è un servizio che individua queste app. Collegando il tuo account Grip, la piattaforma importa automaticamente le app trovate da Grip, insieme al numero di persone che usano ciascuna, un punteggio di rischio e gli avvisi di sicurezza, e le elenca nella tua pagina <a href="#tprm-shadow-saas">Shadow SaaS</a>.</p>
    <p>Viene configurato da un amministratore in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> nella scheda <strong>Grip</strong>. Grip è uno dei due provider Shadow SaaS (l'altro è <a href="#shadow-saas-hero">Hero</a>); solo uno può essere abilitato alla volta.</p>

    <h3>Connessione di Grip (passo dopo passo)</h3>
    <ol class="steps">
        <li>In Grip, crea un <strong>token API</strong> e annota l'URL base del tuo tenant (termina con <code>/public/saas</code>, ad esempio <code>https://tenant.dep.grip.security/public/saas</code>).</li>
        <li>Nella piattaforma, vai su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> e trova la scheda <strong>Grip Security Connection</strong>.</li>
        <li>Seleziona <span class="field-label">Abilita integrazione Grip Security</span>.</li>
        <li>Incolla il tuo URL tenant in <span class="field-label">Server (URL Base Tenant)</span> e il tuo token in <span class="field-label">Token API</span>.</li>
        <li>Fai clic su <span class="btn-label">Salva Configurazione</span>, quindi fai clic su <span class="btn-label">Testa Connessione</span> per confermare. Un messaggio di successo appare come <em>"Connesso a Grip — campione ha restituito 1 record"</em>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grip-card.png" alt="Grip Security Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Grip Security Connection.</strong> Inserisci il tuo URL tenant e il token API, salva, poi testa.</figcaption>
    </figure>

    <h3>Mantenimento automatico aggiornato</h3>
    <p>Usa la scheda condivisa <strong>Reidratazione Programmata</strong> (sotto le schede del provider) per aggiornare i dati del provider abilitato in base a una pianificazione. Seleziona <span class="field-label">Abilita reidratazione programmata</span> e inserisci una <span class="field-label">Pianificazione (espressione cron)</span> &mdash; ad esempio <code>0 2 * * *</code> per ogni giorno alle 2:00; la scheda mostra un riepilogo in linguaggio semplice di quello che hai digitato. Il job viene installato automaticamente nello scheduler del sistema (nessun passo manuale sul server) e sopravvive ai riavvii. Puoi anche fare clic su <span class="btn-label">Esegui Ora</span> per aggiornare immediatamente. La stessa pianificazione serve qualunque provider (Grip o Hero) sia attualmente abilitato.</p>

    <h3>Cosa vedrai in seguito</h3>
    <p>Le app scoperte appaiono nella pagina <span class="menu-label">Shadow SaaS</span> come voci <strong>In attesa</strong> con un punteggio di rischio (mostrato su scala 1&ndash;5), categoria e numero di utenti. Un'app In attesa si può <strong>Negare</strong> (contrassegnarla come non autorizzata e facoltativamente bloccarla in Zscaler) o <strong>Ignorare</strong>. Per inserire le app come fornitori, selezionale e fai clic su <span class="btn-label">Inserisci selezionati</span>. Un'app che hai negato mostra un pulsante <strong>Consenti</strong>, che la inserisce come fornitore e rimuove il blocco in Zscaler. Quando Grip è connesso, il pulsante Ignora si chiama <strong>Tollera</strong> e lo stato mostra <strong>Tollerato</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/shadow-saas.png" alt="Shadow SaaS list page" loading="lazy">
        <figcaption><strong>La pagina Shadow SaaS.</strong> App scoperte e importate con il loro rischio e le azioni. Le app inserite come fornitori vengono saltate nelle sincronizzazioni future, e tutto ciò che ignori o tolleri rimane tale, a meno che il suo stato non venga modificato in Grip.</figcaption>
    </figure>

    <h3>Origine dati Live vs. Locale (in cache)</h3>
    <p>Nella scheda Grip Security Connection, <span class="field-label">Origine dati</span> controlla da dove leggono le pagine Grip:</p>
    <ul>
        <li><strong>Live</strong> &mdash; chiama l'API Grip per ogni pagina. Sempre aggiornata, ma più pesante sull'API.</li>
        <li><strong>Locale (Idratata/in cache)</strong> &mdash; serve dalla copia dei dati Grip conservata nel database della piattaforma. Più leggera sull'API. In modalità Locale ogni sincronizzazione <strong>aggiorna completamente</strong> quella copia; tra una sincronizzazione e l'altra le pagine servono dallo snapshot invece di chiamare Grip.</li>
    </ul>

    <h3>Osservare e controllare una sincronizzazione</h3>
    <p>Mentre una sincronizzazione è in esecuzione, la scheda <strong>Ultima Sincronizzazione</strong> mostra un indicatore di avanzamento live &mdash; <em>&ldquo;Idratazione dei roster per app &mdash; NN% (D / T app)&rdquo;</em> &mdash; sopra un pulsante <span class="btn-label">Interrompi Sincronizzazione</span> che annulla l'esecuzione in modo cooperativo. Per cancellare completamente i dati Grip serviti localmente, usa <span class="btn-label">Cancella Dati</span> sulla stessa scheda: cancella le tabelle mirror di Grip, le righe Grip nell'elenco Shadow SaaS e la telemetria Grip registrata sui record dei fornitori (la scheda SaaS Data). La tua cronologia di sincronizzazione viene conservata, e la sincronizzazione successiva reidrata tutto da Grip.</p>

    <h3>Valutazione SecurityScorecard (SSC)</h3>
    <p>Quando Grip è connesso, una colonna <strong>SSC</strong> mostra il voto in lettere <strong>SecurityScorecard</strong> (A&ndash;F) di ogni app o fornitore nell'elenco Shadow SaaS e nell'elenco SRS dei fornitori, e nella scheda SaaS Data del fornitore. Appare solo mentre Grip è abilitato.</p>

    <h3>La scheda &ldquo;SaaS Data&rdquo; del fornitore</h3>
    <p>Quando un fornitore corrisponde a un'app scoperta da Grip, sulla pagina di quel fornitore appare una scheda <strong>SaaS Data</strong> di sola lettura, che mostra la telemetria Grip raccolta durante la sincronizzazione senza lasciare il fornitore: <strong>Prima Scoperta</strong>, <strong>Account Attivi</strong> (un link nell'elenco degli utenti interessati), <strong>Ultimo Utilizzo Noto</strong>, classificazione dell'app, il voto <strong>Security Scorecard</strong>, categoria, profondità AI, segnali di conformità e supporto SAML/MFA.</p>

    <h3>Avvisi di violazione Grip</h3>
    <p>Grip può anche inviare gli incidenti di sicurezza nella piattaforma. Seleziona <span class="field-label">Invia le informazioni sulle violazioni di Grip in Avvisi di Violazione / Cyber</span> nella scheda di connessione e gli avvisi Grip &ldquo;Security Incident Detected&rdquo; vengono scritti nel tuo elenco <a href="#breach-alerts">Avvisi di Violazione / Cyber</a> a ogni sincronizzazione. (Questo richiede anche che la funzionalità Avvisi di Violazione/Cyber sia abilitata in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni Email</span>.)</p>
    <div class="callout callout-info">
        <strong>I dati personali sono crittografati a riposo.</strong> Nomi, indirizzi email e altri dettagli personali nei dati Grip in cache sono crittografati nel database e decrittografati solo quando vengono mostrati nell'app o restituiti dall'API. Questo è automatico e non richiede alcuna configurazione.
    </div>
</div>

<div class="doc-section" id="posture-management-role">
    <h2>Ruolo Posture Management (Grip)</h2>
    <p>Grip controlla le impostazioni di sicurezza dei tenant SaaS connessi, per esempio un tenant Okta o un tenant Microsoft 365, e i risultati compaiono in <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Moduli</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Postura</span> &rarr; <span class="menu-label">Gestione della postura</span>. Il gruppo <strong>Posture Management</strong> consente di dare a qualcuno l'accesso alla postura dei soli tenant <em>scelti</em>. Un amministratore Okta, per esempio, può vedere la postura del tenant Okta senza vedere nient'altro nella piattaforma. Il gruppo è disponibile solo mentre l'<a href="#shadow-saas-grip">integrazione Grip</a> è abilitata.</p>

    <h3>Cosa vede un utente Posture Management</h3>
    <ul>
        <li><strong>Gestione della postura</strong> solo per i propri tenant: il punteggio di postura, le schede dei tenant e dei domini di sicurezza, l'elenco dei controlli e i risultati di ciascun controllo. Un controllo di qualsiasi altro tenant non può essere aperto.</li>
        <li><strong>ITDR</strong> (minacce all'identità) solo per i propri tenant. Grip non indica da quale tenant provenga una minaccia, quindi una minaccia viene mostrata solo quando esattamente un tenant connesso proviene dallo stesso prodotto (ad esempio una minaccia Azure AD e l'unico tenant Microsoft 365). Una minaccia che potrebbe appartenere a più di un tenant viene loro nascosta.</li>
        <li>Nessun'altra pagina Shadow SaaS. Un utente il cui unico gruppo è Posture Management viene portato direttamente a Gestione della postura dopo l'accesso.</li>
        <li>Non possono aggiornare i dati da Grip né esentare personalmente i risultati; possono <strong>richiedere</strong> un'esenzione (vedi sotto).</li>
    </ul>
    <p>Gli utenti Administrator, Cyber TPRM e Auditor continuano a vedere tutti i tenant, esattamente come prima.</p>

    <h3>Concedere l'accesso ai tenant (passo dopo passo)</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti</span> e fai clic sul pulsante <span class="btn-label">Gruppi</span> nella riga dell'utente.</li>
        <li>Seleziona <span class="field-label">Posture Management</span>. Sotto i gruppi compare un elenco dei <strong>tenant SaaS connessi</strong>. Sono i tenant per i quali Grip riporta controlli di postura, con il prodotto e il numero di controlli di ciascun tenant.</li>
        <li>Seleziona i tenant che questo utente può vedere, ad esempio <em>Okta SSPM</em> e <em>O365</em>.</li>
        <li>Fai clic su <span class="btn-label">Salva assegnazioni</span>. La modifica viene registrata nel registro attività.</li>
    </ol>
    <p>Per modificare i tenant in seguito, apri la stessa finestra di dialogo e selezionali o deselezionali. Rimuovere l'utente dal gruppo rimuove anche il suo accesso ai tenant. Se non compare alcun tenant, esegui prima una sincronizzazione Grip: i tenant vengono elencati quando Grip ha restituito i controlli di postura.</p>

    <h3>Richiedere e approvare le esenzioni</h3>
    <p>Un'esenzione indica che un risultato è un rischio accettato, quindi non viene più conteggiato nel punteggio di postura. Gli utenti Posture Management possono richiederne una; solo un approvatore può concederla.</p>
    <ol class="steps">
        <li>L'utente apre un controllo, seleziona i risultati, scrive una <span class="field-label">Giustificazione</span>, imposta facoltativamente una data di scadenza e fa clic su <span class="btn-label">Richiedi esenzione per i selezionati</span>.</li>
        <li>I risultati mostrano <strong>In attesa di approvazione</strong>. Una richiesta non cambia ancora nulla: il controllo mantiene il suo stato e il punteggio resta invariato. L'utente può fare clic su <span class="btn-label">Ritira</span> per una richiesta in sospeso.</li>
        <li>Gli approvatori (Administrator e Cyber TPRM) vedono <strong>Richieste di esenzione in attesa della tua approvazione</strong> nella pagina Gestione della postura e un conteggio accanto a Gestione della postura nella barra laterale. Aprono il controllo e fanno clic su <span class="btn-label">Approva</span>, oppure su <span class="btn-label">Respingi</span> con un motivo facoltativo.</li>
        <li>All'approvazione la piattaforma verifica prima che Grip riporti ancora il risultato e che la data di scadenza sia ancora valida, quindi crea l'esenzione. L'esenzione mostra chi l'ha richiesta. Se Grip non riporta più il risultato, la richiesta viene invece chiusa.</li>
    </ol>
    <p>Gli utenti vedono l'esito delle proprie richieste, e l'eventuale motivo indicato, in <strong>Le tue richieste di esenzione</strong> nella pagina Gestione della postura.</p>

    <h3>Notifiche email</h3>
    <p>Quando l'email è abilitata, ogni nuova richiesta viene inviata via email a ogni approvatore che può vedere tutti i tenant, e ogni decisione viene inviata via email alla persona che l'ha richiesta. Il ritiro di una richiesta non invia nulla. Le email indicano il controllo e il tenant e contengono un collegamento al controllo, ma non nominano mai il risultato stesso, perché i risultati possono identificare delle persone. Il testo si modifica in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni email</span> &rarr; <strong>Shadow SaaS</strong> (template <em>Posture Waiver Requested</em> e <em>Posture Waiver Decided</em>).</p>
    <p>Per interrompere queste email, deseleziona <span class="field-label">Invia email di esenzione della postura</span> nella stessa scheda. Richieste e approvazioni continuano a funzionare; si interrompono solo le email.</p>
    <p>Per inviare le nuove richieste a indirizzi specifici, ad esempio una casella condivisa, inseriscili in <span class="field-label">Destinatari delle richieste di esenzione</span> nella stessa scheda, separati da virgole. Se il campo è vuoto, riceve l'email ogni approvatore che vede tutti i tenant. Le email di decisione vanno sempre al richiedente.</p>

    <h3>Autorizzazioni nella pagina Gruppi ACL</h3>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Gruppi ACL</span> mostra una sezione <strong>Gestione della postura (Grip)</strong> con tre autorizzazioni:</p>
    <table class="doc-table">
        <tr><th>Permesso</th><th>Cosa consente</th></tr>
        <tr><td><code>posture.view</code></td><td>Vedere Gestione della postura e ITDR per i tenant concessi all'utente</td></tr>
        <tr><td><code>posture.waiver_request</code></td><td>Richiedere esenzioni per i risultati di quei tenant</td></tr>
        <tr><td><code>posture.waiver_approve</code></td><td>Approvare o respingere le richieste di esenzione</td></tr>
    </table>
    <p>Il gruppo Posture Management ha visualizzazione e richiesta; Administrator e Cyber TPRM hanno tutti e tre; Auditor ha la visualizzazione. I gruppi predefiniti non possono essere modificati, ma puoi creare un gruppo personalizzato e assegnargli questi permessi. Un gruppo personalizzato con <code>posture.view</code> ottiene anche l'elenco dei tenant nella finestra di dialogo Gruppi.</p>

    <h3>Scheda della dashboard</h3>
    <p>Con Grip connesso, la dashboard può mostrare una scheda <strong>Gestione della postura</strong> con il punteggio di postura, il numero di controlli non superati e il numero di tenant connessi. Gli approvatori vedono anche quante richieste di esenzione sono in attesa; gli altri utenti vedono quanti controlli ad alta gravità non sono superati. Gli utenti Posture Management vedono solo i dati dei propri tenant. Scegli quali schede compaiono in <span class="menu-label">Profilo</span> &rarr; <strong>Moduli dashboard</strong> (fino a 10).</p>
</div>

<div class="doc-section" id="shadow-saas-hero">
    <h2>Integrazione Hero Shadow SaaS</h2>
    <p><strong>HERO Security</strong> è un provider alternativo di Shadow SaaS. Invece di Grip, puoi connettere un account HERO e la piattaforma importa i fornitori scoperti da HERO &mdash; con il loro stato, un punteggio di rischio, il contatto più attivo e un conteggio degli utenti &mdash; nello stesso elenco <a href="#tprm-shadow-saas">Shadow SaaS</a>. Grip e Hero si <strong>escludono a vicenda</strong>: abilitare Hero disabilita automaticamente Grip (e viceversa), quindi l'elenco è sempre alimentato esattamente da un provider.</p>
    <p>Viene configurato da un amministratore in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> nella scheda <strong>Hero</strong>.</p>

    <h3>Connessione di Hero (passo dopo passo)</h3>
    <ol class="steps">
        <li>Nel pannello admin di HERO, crea un <strong>client API</strong> e copia il suo <strong>Client ID</strong> e il <strong>Client Secret</strong> (il segreto viene mostrato una sola volta).</li>
        <li>Nella piattaforma, vai su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> e apri la scheda <strong>Hero</strong> per trovare la scheda <strong>HERO Security Connection</strong>.</li>
        <li>Seleziona <span class="field-label">Abilita integrazione HERO Security</span> (questo disabilita Grip).</li>
        <li>Lascia <span class="field-label">Server (URL Base)</span> come <code>https://api.herosecurity.ai/stable</code> a meno che non ti venga detto diversamente, e incolla il tuo <span class="field-label">Client ID</span> e <span class="field-label">Client Secret</span>.</li>
        <li>Fai clic su <span class="btn-label">Salva Configurazione</span>, quindi <span class="btn-label">Testa Connessione</span>. Un messaggio di successo appare come <em>"Connesso a HERO — campione ha restituito 1 record"</em>.</li>
    </ol>

    <h3>Cosa vedrai in seguito</h3>
    <p>I fornitori HERO appaiono nella pagina <span class="menu-label">Shadow SaaS</span> allo stesso modo delle app Grip &mdash; come voci <strong>In attesa</strong> che puoi Negare o Ignorare, oppure inserire come fornitori con <span class="btn-label">Inserisci selezionati</span>. Per ogni fornitore la piattaforma registra:</p>
    <ul>
        <li><strong>Punteggio di Rischio (1&ndash;5)</strong> &mdash; derivato dal problema di sicurezza aperto più grave che HERO ha per quel fornitore (critico&nbsp;=&nbsp;5 fino a basso&nbsp;=&nbsp;2; i fornitori senza problemi aperti rimangono senza punteggio). È la stessa scala 1&ndash;5 usata da Grip.</li>
        <li><strong>Relationship Manager</strong> &mdash; il contatto osservato più attivo del fornitore (l'utente con la maggiore attività email).</li>
        <li><strong>Numero di Utenti</strong> &mdash; quanti utenti sono stati osservati interagire con il fornitore.</li>
        <li><strong>Tipo di Rischio</strong> &mdash; un riepilogo dei segnali di coinvolgimento di HERO (autorizzazione, attività, coinvolgimento commerciale) e il conteggio dei problemi aperti.</li>
    </ul>
    <p>Alcune colonne che altre fonti forniscono (categoria dell'applicazione, supporto MFA, cronologia delle violazioni, volumi di traffico, condivisione di file) non fanno parte dell'API HERO, quindi rimangono vuote per le righe Hero.</p>

    <div class="callout callout-info">
        <strong>Attenzione ai tempi di sincronizzazione.</strong> HERO restituisce i suoi dati per fornitore e limita il ritmo delle richieste, quindi un aggiornamento completo di un tenant grande richiede diversi minuti in background. Il job programmato e "Esegui Ora" si regolano automaticamente per rimanere entro i limiti di HERO.
    </div>
</div>

<div class="doc-section" id="zscaler">
    <h2>Integrazione Blocco Zscaler</h2>
    <p><strong>Zscaler</strong> è un servizio di sicurezza web che può bloccare l'accesso ai siti web. Con questa integrazione, quando <strong>Neghi</strong> un'app non autorizzata nella pagina Shadow SaaS, la piattaforma può aggiungere automaticamente il dominio web di quell'app a una lista di blocco nel tuo account Zscaler &mdash; così le persone non possono più raggiungerlo. Fare clic su <strong>Consenti</strong> in seguito inserisce l'app come fornitore e rimuove il blocco.</p>
    <p>Viene configurato da un amministratore in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, nella scheda <strong>Zscaler Connection</strong>.</p>

    <h3>Connessione di Zscaler (passo dopo passo)</h3>
    <ol class="steps">
        <li>In Zscaler (ZIdentity), crea un <strong>Client API</strong> e copia il suo <strong>Client ID</strong> e il <strong>Client Secret</strong>. Annota il tuo <strong>dominio personalizzato</strong> (la parte prima di <code>.zslogin.net</code>).</li>
        <li>In ZIA, crea (o scegli) una <strong>categoria URL personalizzata</strong> a cui verranno aggiunti i domini bloccati, e annota il suo nome esatto.</li>
        <li>Nella scheda <strong>Zscaler Connection</strong> della piattaforma, seleziona <span class="field-label">Abilita blocco per categoria URL Zscaler su Nega</span>.</li>
        <li>Compila <span class="field-label">URL API</span> (predefinito <code>https://api.zsapi.net</code>), <span class="field-label">Dominio Personalizzato ZIdentity</span>, <span class="field-label">Client ID</span>, <span class="field-label">Client Secret</span> e il nome della <span class="field-label">Categoria URL</span>.</li>
        <li>Fai clic su <span class="btn-label">Salva Configurazione</span>, quindi <span class="btn-label">Testa Connessione</span> per confermare che le credenziali funzionino.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/zscaler-card.png" alt="Zscaler Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Zscaler Connection.</strong> Quando abilitato, il pulsante <strong>Nega</strong> su un'app Shadow SaaS aggiunge il suo dominio alla Categoria URL che hai indicato qui. La categoria deve già esistere in Zscaler.</figcaption>
    </figure>
    <div class="callout callout-info">
        <strong>Se il blocco è disattivato,</strong> negare un'app la contrassegna solo come non autorizzata nella piattaforma; nulla viene inviato a Zscaler. Vedrai <em>"Contrassegnato come non autorizzato. L'integrazione Zscaler non è abilitata; il dominio non è stato bloccato."</em>
    </div>
</div>


<div class="doc-section" id="breach-alerts">
    <h2>Avvisi di Violazione / Cyber</h2>
    <p>La pagina <strong>Violazioni / Avvisi Cyber</strong> raccoglie in un unico posto i segnali di violazione e di intelligence sulle minacce per la catena di fornitura dei fornitori. Aprila da <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Violazioni / Avvisi Cyber</span> &rarr; <span class="menu-label">Avvisi di Violazione</span>; un contrassegno rosso mostra il numero di nuovi avvisi. Possono vederla gli amministratori, gli utenti Cyber TPRM e gli auditor.</p>

    <h3>Da dove provengono gli avvisi</h3>
    <p>Gli avvisi includono le violazioni rilevate dagli scanner AI di Violazione &amp; OSINT (vedi <a href="#admin-ai">Integrazione AI</a>) e, quando abilitati, gli incidenti di sicurezza da <a href="#shadow-saas-grip">Grip</a>. Ogni avviso mostra l'entità interessata, gli utenti potenzialmente colpiti, la tecnologia e quando è stato rilevato. Un incidente su un'app SaaS che <strong>non</strong> hai inserito come fornitore viene contrassegnato come <strong>&ldquo;Shadow SaaS&rdquo;</strong> con il numero di utenti potenzialmente colpiti; se quell'app viene inserita in seguito, gli incidenti futuri si collegano invece al fornitore. Apri un avviso per vedere i fornitori interessati, ciascuno con un link.</p>

    <h3>Chi è stato colpito</h3>
    <p>Per un incidente proveniente da Grip, il conteggio degli utenti colpiti rimanda a un elenco di <strong>utenti interessati</strong> per quell'app. L'elenco è paginato e filtrabile (ad esempio per metodo di autenticazione), e ha una casella <strong>Cerca per nome o email</strong> per trovare una persona specifica. Poiché il roster è memorizzato crittografato, la ricerca viene eseguita sui dati decrittografati nell'applicazione, quindi funziona allo stesso modo dell'ordinamento e della paginazione.</p>

    <h3>Elaborare gli avvisi in blocco</h3>
    <p>Gli amministratori e gli utenti Cyber TPRM ottengono una barra degli strumenti a selezione multipla nell'elenco. Seleziona gli avvisi che vuoi (o usa <strong>Seleziona tutti</strong>) e applica un'azione a tutti contemporaneamente:</p>
    <ul>
        <li><span class="btn-label">Conferma</span> &mdash; contrassegna gli avvisi come visti.</li>
        <li><span class="btn-label">Falso Positivo</span> &mdash; contrassegnali come non un problema reale.</li>
        <li><span class="btn-label">Elimina</span> &mdash; rimuovili. <strong>Solo amministratori</strong>, e confermato prima dell'esecuzione.</li>
    </ul>
</div>


<!-- ================================================================
     LEGAL: CCPA AND CONTRACTS (CLM)
     ================================================================ -->
<div class="doc-section" id="legal-overview">
    <h2>La sezione Legale: CCPA e Contratti (CLM)</h2>
    <p>La sezione <span class="menu-label">Legale</span> della barra laterale contiene due moduli facoltativi. Entrambi sono disattivati finché un amministratore non li attiva.</p>
    <ol class="steps">
        <li>Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>.</li>
        <li>Attiva il <strong>Modulo CCPA</strong>, la <strong>Gestione del ciclo di vita dei contratti (CLM)</strong> o entrambi, quindi fai clic su <span class="btn-label">Salva funzionalità</span>.</li>
        <li>Assegna alle persone i gruppi corretti in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti</span> con il pulsante <span class="btn-label">Gruppi</span>, per esempio <strong>Legal</strong> o <strong>Procurement</strong>.</li>
    </ol>
    <p>Disattivando un modulo nascondi le sue pagine, i suoi modelli e le sue domande. I dati vengono conservati e tornano quando lo riattivi.</p>
    <h3>Dove si trova tutto</h3>
    <table class="doc-table">
        <tr><th>Pagina</th><th>Cosa fai</th><th>Chi la vede</th></tr>
        <tr><td><span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Contratti (CLM)</span></td><td>L'elenco dei contratti, i nuovi contratti, i rinnovi, le approvazioni in attesa di te. Rimanda alla dashboard, al playbook, alla pagina di importazione e alle impostazioni</td><td>Legal, Procurement, Cyber TPRM, Administrator *</td></tr>
        <tr><td><span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Dashboard contratti</span></td><td>Grafici e un elenco dei contratti che richiedono attenzione</td><td>Le stesse persone</td></tr>
        <tr><td><span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Fornitori CCPA</span></td><td>Fornitori nell'ambito del CCPA, i loro questionari e le loro lacune</td><td>Legal, Cyber TPRM, Administrator</td></tr>
        <tr><td><span class="menu-label">Firme in sospeso</span> (in cima alla barra laterale)</td><td>Contratti in attesa della tua firma</td><td>Firmatari autorizzati</td></tr>
        <tr><td><span class="menu-label">Impostazioni CLM</span> (nella pagina Contratti, oppure <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni CLM</span>)</td><td>Politica di accesso, regole di approvazione, avvisi e le connessioni a Microsoft 365, DocuSign e Acrobat Sign</td><td>Le persone che gestiscono i contratti; le connessioni sono riservate agli amministratori</td></tr>
    </table>
    <p>* Questa è l'impostazione predefinita. La <a href="#legal-clm-access">Politica di accesso ai contratti</a> può modificare chi legge e chi gestisce i contratti.</p>
    <h3>Un contratto dall'inizio alla fine</h3>
    <ol>
        <li>L'ufficio Approvvigionamento o l'ufficio Legale <a href="#legal-clm-create">crea il contratto</a> e carica la prima bozza.</li>
        <li>L'ufficio Legale <a href="#legal-clm-ai">lo confronta con il playbook</a> e con il rischio del fornitore e aggiunge le tutele mancanti.</li>
        <li>L'ufficio Legale <a href="#legal-contract-portal">lo condivide con la controparte</a> ed esamina le sue modifiche.</li>
        <li>I colleghi <a href="#legal-clm-approval-rules">approvano</a> la versione finale dopo una <a href="#legal-clm-final-review">revisione finale</a>.</li>
        <li>Il contratto viene <a href="#legal-contract-signature">firmato</a> e passa allo stato Firmato.</li>
        <li>Gli <a href="#legal-clm-renewals">avvisi di rinnovo</a> ricordano in tempo utile di rinnovare, rinegoziare o dare preavviso.</li>
    </ol>
</div>

<div class="doc-section" id="legal-ccpa">
    <h2>Fornitori CCPA</h2>
    <p>Il <strong>Modulo CCPA</strong> aiuta a individuare e valutare i fornitori che trattano informazioni personali di residenti in California ai sensi del California Consumer Privacy Act. Un amministratore lo attiva in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>.</p>
    <h3>1. Il modulo di onboarding pone le domande per definire l'ambito</h3>
    <p>Le nuove richieste di fornitori includono una sezione <strong>Privacy California (CCPA)</strong> con cinque brevi domande: se il fornitore accederà a informazioni personali di residenti in California, se effettua tracciamento pubblicitario o usa i nostri dati per sé, se i dati sono sensibili, se il fornitore ci fornisce dati personali e se sono coinvolti minori di 16 anni o decisioni automatizzate. Le risposte determinano tre elementi:</p>
    <ul>
        <li><strong>Stato:</strong> <span class="status-label">Nell'ambito CCPA</span>, <span class="status-label">Fuori ambito CCPA</span> o <span class="status-label">Non valutato</span>.</li>
        <li><strong>Rischio:</strong> Rischio alto o Rischio standard.</li>
        <li><strong>Ruolo probabile:</strong> fornitore di servizi o contraente, terza parte (vendita o condivisione), oppure fonte di dati o data broker. L'ufficio Legale conferma il ruolo.</li>
    </ul>
    <p>Quando un fornitore risulta nell'ambito, riceve un contrassegno CCPA e il gruppo <strong>Legal</strong> viene informato via email. Il risultato è mostrato nel riquadro <strong>Privacy California (CCPA)</strong> della scheda <strong>Fornitore</strong> del fornitore.</p>
    <h3>2. Lavora sull'elenco Fornitori CCPA</h3>
    <p>Apri <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Fornitori CCPA</span>. Le schede <span class="field-label">Nell'ambito</span>, <span class="field-label">Fuori ambito</span> e <span class="field-label">Non valutato</span> suddividono i fornitori. Ogni riga mostra il rischio, il ruolo probabile, se lo stato deriva dalle risposte o è stato impostato manualmente, lo stato del questionario e le lacune aperte. Nell'elenco Onboarding Fornitori, il filtro <span class="field-label">Solo CCPA</span> mostra gli stessi fornitori.</p>
    <h3>3. Invia il questionario</h3>
    <ol class="steps">
        <li>Apri il fornitore e vai alla relativa scheda <strong>Valutazioni</strong>.</li>
        <li>Fai clic su <span class="btn-label">+ Nuova valutazione</span> e scegli <strong>CCPA Vendor Privacy Assessment</strong>.</li>
        <li>Controlla il destinatario e creala. Il fornitore riceve un link via email.</li>
    </ol>
    <p>Il questionario contiene 60 domande in 10 sezioni; le domande non pertinenti al fornitore restano nascoste. Non viene mai inviato automaticamente. L'ufficio Legale, Cyber TPRM e gli amministratori possono inviarlo a qualsiasi fornitore.</p>
    <h3>4. Colma le lacune</h3>
    <p>Ogni risposta che non soddisfa il requisito è elencata come <strong>lacuna</strong>, con il riferimento normativo, la gravità e indicazioni su cosa richiedere. Il fornitore non vede mai questo elenco. Per ogni lacuna registra una decisione con una nota: Aperta, In correzione, Rischio accettato, Risolta o Non applicabile. Gli amministratori e gli utenti Cyber TPRM possono anche trasformare una lacuna in un follow-up nel <a href="#tprm-action-plan">Piano d'azione</a> del fornitore.</p>
    <h3>Impostazione manuale dello stato</h3>
    <p>Gli amministratori e gli utenti Cyber TPRM possono aprire <span class="field-label">Imposta manualmente lo stato CCPA</span> nel riquadro CCPA, scegliere lo stato e indicare un motivo. Uno stato manuale rimane finché non scegli di nuovo <span class="field-label">Usa le risposte di onboarding</span>. Ogni modifica viene registrata.</p>
    <div class="callout callout-info">
        <strong>CCPA e contratti:</strong> quando è attivo anche il CLM, il contratto di un fornitore nell'ambito mostra un <strong>Runbook CCPA</strong> che inserisce nel contratto le clausole richieste. Vedi <a href="#legal-clm-ai">Playbook, revisione con IA e runbook</a>.
    </div>
    <div class="callout callout-warning">
        <strong>Non costituisce consulenza legale:</strong> il risultato sull'ambito e l'elenco delle lacune aiutano i tuoi consulenti legali a lavorare più rapidamente. Non sostituiscono una decisione legale.
    </div>
</div>

<div class="doc-section" id="legal-contracts">
    <h2>Contratti (CLM): stati, versioni e commenti</h2>
    <p>La <strong>Gestione del ciclo di vita dei contratti</strong> conserva in un unico posto ogni contratto, ogni sua versione e tutto ciò che gli è accaduto. Un amministratore la attiva in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>; la apri da <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Contratti (CLM)</span>. La <a href="#legal-clm-access">Politica di accesso ai contratti</a> stabilisce chi legge e chi gestisce i contratti.</p>

    <h3>Stati e chi può modificare</h3>
    <p>Un contratto passa attraverso <strong>Acquisizione, Redazione, Revisione legale, Negoziazione, Approvazione, Pronto per la firma, Firmato</strong> (oppure <strong>Scaduto</strong> / <strong>Risolto</strong>). L'ufficio Approvvigionamento apre le richieste e può modificarle in Acquisizione e Redazione, poi le invia in Revisione legale. Dalla Revisione legale fino all'Approvazione, l'ufficio Approvvigionamento può solo visualizzare un contratto, a meno che un utente del gruppo Legal non conceda a una persona specifica i diritti di modifica nel riquadro <span class="field-label">Accesso in modifica per l'approvvigionamento</span>. <strong>Pronto per la firma</strong> blocca un'unica versione finale (senza revisioni tracciate, commenti o testo nascosto): non puoi caricare nulla di nuovo finché l'ufficio Legale non riporta indietro il contratto. Quando gli acquisti inviano un contratto alla revisione legale, il suo responsabile legale (o il gruppo legale) riceve un'e-mail.</p>

    <h3>Versioni, confronto e revisione di ogni file</h3>
    <ul>
        <li><strong>Carica</strong> file Word (.docx) o PDF, della tua parte o della controparte. Ogni file viene conservato esattamente come caricato, con la sua impronta SHA-256, e analizzato alla ricerca di malware.</li>
        <li>Ogni versione viene esaminata automaticamente: revisioni, commenti, testo nascosto, contenuti a rischio come macro o collegamenti esterni, e <strong>modifiche fatte senza rilevamento modifiche</strong> rispetto alla versione da cui deriva.</li>
        <li><strong>Confronta</strong> due versioni qualsiasi e scarica un confronto Word con vere revisioni, oppure una copia PDF. La formattazione Word viene mantenuta.</li>
        <li><strong>Ripristina</strong> una versione precedente: viene aggiunta di nuovo come nuova versione, quindi non si perde nulla.</li>
    </ul>

    <h3>Lavorare con le modifiche della controparte</h3>
    <ol class="steps">
        <li>Nella scheda <span class="field-label">Commenti</span>, usa <span class="btn-label">Scarica vN per la controparte</span>, oppure invia il link sicuro descritto più avanti. I commenti interni vengono esclusi e il file contiene un riferimento nascosto alla versione che hai inviato. N è il numero di versione (per esempio v7); ottieni una copia Word che puoi inviare al fornitore in sicurezza.</li>
        <li>Quando la loro copia torna indietro, caricala e lascia <span class="field-label">Basata su</span> su automatico. Viene associata alla versione che hai inviato, anche se nel frattempo hai creato versioni più recenti.</li>
        <li>Nella scheda <span class="field-label">Approva o contesta</span>, accetta o rifiuta ogni revisione, spunta <span class="field-label">Rimetti la nostra formulazione</span> per le modifiche fatte senza rilevamento modifiche, oppure accetta o rifiuta tutte le altre. Le tue decisioni vengono salvate come nuova versione; il loro file viene conservato così come ricevuto.</li>
    </ol>

    <h3>Commenti e note</h3>
    <p>I commenti Word di una versione sono contrassegnati come <strong>interni</strong> o <strong>condivisi</strong>. Solo i commenti condivisi finiscono nella copia per la controparte. Puoi anche aggiungere un commento al documento, oppure una nota interna che non viene mai scritta in alcun file. In un file dell'altra parte, ogni commento parte come interno. Quelli di persone che non sono utenti qui sono elencati con un pulsante che condivide tutti i commenti di quella persona; condividi quelli dell'altra parte perché la conversazione resti nel file.</p>

    <h3>Revisione IA e domande (facoltativo)</h3>
    <p>L'ufficio Legale può confrontare una versione con il proprio playbook, fare domande su di essa e far redigere modifiche. Vedi <a href="#legal-clm-ai">Playbook, revisione con IA e runbook</a>.</p>

    <h3>Registro attività</h3>
    <p>Ogni caricamento, download, cambio di stato, decisione e azione sul portale viene registrato in un registro a prova di manomissione: ogni voce è concatenata alla precedente e la pagina mostra se la catena è intatta.</p>
</div>

<div class="doc-section" id="legal-clm-create">
    <h2>Creare un contratto e ritrovarlo</h2>
    <h3>Nuovo contratto</h3>
    <ol class="steps">
        <li>Apri <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Contratti (CLM)</span> e fai clic su <strong>Nuovo contratto</strong>.</li>
        <li>Inserisci un <span class="field-label">Titolo</span> e scegli il <span class="field-label">Tipo di contratto</span>: Accordo quadro di servizi (MSA), Contratto di servizi professionali (PSA), Descrizione delle attività (SOW), Modulo d'ordine, Accordo sul trattamento dei dati (DPA), Accordo di riservatezza (NDA), Business Associate Agreement (BAA), Emendamento, Rinnovo, Contratto di licenza, Lettera integrativa o Altro.</li>
        <li>Digita nella casella <span class="field-label">Fornitore</span> per trovare il fornitore per azienda, dominio oppure nome o email del contatto, e <strong>sceglilo dall'elenco</strong>. Il testo solo digitato non collega alcun fornitore. Il collegamento è ciò che porta nel contratto il rischio, l'assicurazione e lo stato CCPA del fornitore.</li>
        <li>Aggiungi la <span class="field-label">Controparte (entità giuridica)</span>, il valore, la valuta e le date note. L'ufficio Legale può impostare il <span class="field-label">Responsabile legale</span>; puoi impostare anche un <span class="field-label">Responsabile acquisti/approvvigionamento</span>.</li>
        <li>Crealo. Il contratto inizia in <span class="status-label">Acquisizione</span>. Carica la prima bozza Word o PDF nella sua pagina.</li>
    </ol>
    <h3>L'elenco dei contratti</h3>
    <ul>
        <li><strong>Schede:</strong> <span class="field-label">Aperti</span>, <span class="field-label">Rinnovi</span>, <span class="field-label">In revisione legale</span>, <span class="field-label">Pronti per la firma</span>, <span class="field-label">Chiusi</span> e <span class="field-label">Tutti</span>. La casella di ricerca cerca in tutte, e <span class="btn-label">Esporta CSV</span> scarica l'elenco visualizzato.</li>
        <li><strong>In attesa di te:</strong> le approvazioni che ti sono state richieste, i compiti lasciati da un collega e le richieste di eliminazione sono mostrati sopra l'elenco.</li>
    </ul>
    <h3>Dashboard contratti</h3>
    <p><span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Dashboard contratti</span> mostra i contratti aperti, il valore in vigore, ciò che è in attesa di firma, ciò che si rinnova o scade nei prossimi 90 giorni, quanto dura ogni fase e quali clausole del playbook i fornitori contestano più spesso. Fai clic su una barra per aprire i contratti corrispondenti. <span class="field-label">Da gestire</span> elenca quelli con una scadenza e nessuna decisione, una comunicazione mancante o tardiva, una lacuna assicurativa o nessun avanzamento da più di 30 giorni.</p>
    <h3>Contratti per l'approvvigionamento</h3>
    <p><span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Approvvigionamento</span> &rarr; <span class="menu-label">Contratti</span> è una pagina diversa: elenca i documenti contrattuali archiviati con i fornitori. Un contratto CLM firmato vi viene archiviato automaticamente e la sua data di scadenza segue il contratto, così l'ufficio Legale e l'ufficio Approvvigionamento lavorano sempre con una sola data.</p>
</div>

<div class="doc-section" id="legal-clm-ai">
    <h2>Playbook, revisione con IA, rischio del fornitore e runbook</h2>
    <h3>Il playbook</h3>
    <p>Il playbook è l'elenco delle clausole dell'ufficio Legale con la sua posizione su ciascuna: la formulazione preferita, un'alternativa accettabile e la linea rossa. Lo apri con <span class="menu-label">Playbook</span> nella pagina Contratti. Una clausola può contenere un testo standard, applicarsi solo ad alcuni tipi di contratto ed essere obbligatoria quando il fornitore presenta un determinato rischio, per esempio quando tratta informazioni personali. La piattaforma include un playbook predefinito che l'ufficio Legale può modificare.</p>
    <h3>Revisione con IA</h3>
    <p>Un amministratore attiva la <span class="field-label">Revisione dei contratti con IA</span> in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>, con una piattaforma di IA configurata in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integrazione IA</span>. Il testo del contratto viene quindi inviato a tale piattaforma.</p>
    <ul>
        <li><strong>Esamina una versione:</strong> ogni clausola del playbook riceve un risultato (Conforme alla nostra posizione, Alternativa accettabile, Peggiore della nostra alternativa o Mancante) con la citazione su cui si basa. Le modifiche rispetto all'ultima versione sono spiegate in parole semplici. Una finestra mostra ogni passaggio e clausola durante la revisione.</li>
        <li><strong>Fai una domanda su questo contratto:</strong> digita una domanda come "Il fornitore può modificare i prezzi senza il nostro consenso?". La risposta proviene solo dal contratto, con citazioni.</li>
        <li><strong>Redigi le modifiche:</strong> l'IA trasforma un suggerimento in modifiche precise. Le controlli, e quelle che mantieni diventano revisioni tracciate in una nuova versione. Quando più clausole hanno bozze, <strong>Modifiche redatte pronte da applicare</strong> applica insieme quelle selezionate, in un'unica versione. Una clausola che il contratto non ha ancora entra in un paragrafo a sé. Una bozza che non può più essere applicata, perché il suo testo è cambiato, resta nell'elenco: redigila di nuovo o toglila.</li>
    </ul>
    <p>Ogni citazione viene verificata rispetto al documento, il testo nascosto non viene mai inviato e il testo di un contratto che tenta di impartire istruzioni all'IA non viene seguito, ma ti viene segnalato. La revisione con IA non è consulenza legale e può omettere o interpretare in modo errato delle clausole.</p><p>Le modifiche tracciate fatte dalla tua parte sono indicate come nostre. Puoi mantenerle, ritirarle o riformularle.</p>
    <h3>Rischio del fornitore e "Aggiungi al documento"</h3>
    <p>Il riquadro <span class="field-label">Rischio fornitori</span> mostra ciò che i tuoi registri dicono del fornitore (risposte di onboarding, valutazione di sicurezza, avvisi di violazione, revisione della privacy) e quali tutele ciò richiede. <span class="btn-label">Aggiungi al documento</span> inserisce una tutela mancante nell'ultima versione Word come revisione tracciata. La controparte non vede mai questo riquadro. Per aggiungere più clausole insieme, usi <strong>Più clausole insieme</strong> nella stessa scheda: selezioni le clausole, scelga il testo una sola volta e prema il pulsante. Il testo della revisione IA viene prima preparato come bozza, così può controllarlo prima di inserirlo. Una clausola che non può essere collocata viene indicata per nome e non ferma le altre.</p><p>Per l'ufficio legale, Cyber TPRM e gli amministratori la scheda mostra anche l'ultima analisi FAIR completata del fornitore: la perdita attesa all'anno (per prezzo e condizioni), il costo di un incidente grave (il caso peggiore, per il limite di responsabilità) e un massimale consigliato di assicurazione cyber. Avvisa quando il contratto o il certificato del fornitore prevedono meno. Non condividere queste cifre con il fornitore.</p>
    <h3>Runbook</h3>
    <p>Un runbook è una checklist che compare nella pagina del contratto quando è pertinente. Ciascuno può aggiungere le proprie clausole mancanti come revisioni tracciate e mostra cosa resta da fare prima della firma.</p>
    <table class="doc-table">
        <tr><th>Runbook</th><th>Mostrato quando</th><th>Cosa controlla</th></tr>
        <tr><td><strong>CCPA</strong></td><td>Il fornitore è nell'ambito CCPA</td><td>Il ruolo del fornitore, le clausole che il CCPA richiede per quel ruolo, il questionario e le relative lacune aperte</td></tr>
        <tr><td><strong>Crittografia resistente ai computer quantistici</strong></td><td>Il fornitore tratta dati sensibili</td><td>La clausola sulla crittografia post-quantistica e se il server del fornitore accetta uno scambio di chiavi resistente ai computer quantistici</td></tr>
        <tr><td><strong>Prezzi al rinnovo automatico</strong></td><td>Il contratto si rinnova automaticamente</td><td>Il prezzo resta invariato a meno che entrambe le parti non firmino un emendamento, e risulta registrato un periodo di preavviso</td></tr>
    </table>
</div>

<div class="doc-section" id="legal-clm-word">
    <h2>Modificare insieme in Word per il Web (SharePoint)</h2>
    <p>I colleghi possono modificare insieme una bozza in Word per il Web. La controparte non vede mai SharePoint; continua a usare il link sicuro.</p>
    <h3>Quando Microsoft 365 è connesso</h3>
    <ol class="steps">
        <li>Nel contratto, apri <span class="field-label">Modifica in Word per il Web (SharePoint)</span>, scegli la versione e fai clic su <span class="btn-label">Modifica in Word per il Web</span>. Nella tua raccolta SharePoint viene inserita una copia con Revisioni attivate.</li>
        <li>Modificala e commentala con i tuoi colleghi. <span class="btn-label">Verifica le modifiche</span> mostra chi l'ha modificata per ultimo.</li>
        <li>Fai clic su <span class="btn-label">Riporta come nuova versione</span>. Diventa una nuova versione interna con i consueti controlli. I commenti inseriti lì restano interni finché non li condividi.</li>
    </ol>
    <h3>Quando non è connesso</h3>
    <p>Scarica la copia per SharePoint dallo stesso riquadro, caricala personalmente in SharePoint e, al termine, carica la copia revisionata.</p>
    <h3>Connessione di Microsoft 365 (amministratori)</h3>
    <p>Apri <span class="menu-label">Impostazioni CLM</span> e compila il riquadro <strong>Microsoft 365</strong>: ID directory, ID applicazione, certificato o segreto client, sito e raccolta SharePoint. Il riquadro elenca ogni passaggio per l'amministratore di Microsoft 365. L'app ottiene l'accesso a un solo sito (Sites.Selected). Fai clic su <span class="btn-label">Salva e verifica</span>.</p>
</div>

<div class="doc-section" id="legal-contract-portal">
    <h2>Condividere un contratto con la controparte (link sicuro)</h2>
    <p>Invece di scambiarsi file via email, il Legale può inviare al team legale della controparte un <strong>link sicuro</strong>. Tramite il link possono scaricare la versione che hai scelto, caricare la loro risposta, inviarti un messaggio o confermare di essere d'accordo.</p>
    <ol class="steps">
        <li>Nel contratto, apri il riquadro <span class="field-label">Condividi con la controparte</span> e <span class="field-label">Invia un link sicuro</span>.</li>
        <li>Inserisci l'email (e il nome) del destinatario, scegli la versione da condividere, per quanti giorni il link è valido (da 1 a 60, predefinito 14), se può caricare una risposta e un messaggio facoltativo.</li>
        <li>Fai clic su <span class="btn-label">Crea link</span>. Il link viene inviato via email al destinatario e mostrato a te perché tu possa copiarlo. Finché è valido, puoi mostrarlo di nuovo con <span class="btn-label">Mostra link</span>; l'operazione viene registrata nel registro attività.</li>
    </ol>
    <p><strong>Cosa vede la controparte:</strong> ogni volta che apre il link in un nuovo browser, le inviamo via email un codice di 6 cifre, così un link inoltrato è inutile per chiunque altro. Dopo aver inserito il codice può scaricare la versione condivisa (senza i commenti interni), caricare file Word o PDF, inviare un messaggio e spuntare una casella per confermare di essere d'accordo con la versione condivisa. I suoi caricamenti diventano nuove versioni della controparte, associate alla versione che hai condiviso, con tutti i controlli consueti. Quando crei il link, <strong>Nel browser il destinatario può</strong> stabilisce se può suggerire modifiche e commentare, solo commentare o nessuna delle due cose; puoi cambiarlo in seguito nella scheda. Nel suo editor ogni modifica viene tracciata, non può accettare né rifiutare modifiche e vede solo i commenti condivisi. Può salvare una bozza privata che nessuno da parte tua può vedere; ricevi una nuova versione quando preme Invia. Word resta sempre possibile. Prima di condividere un commento interno, la scheda Commenti mostra il testo esatto e chi potrà vederlo.</p>
    <p><strong>Cosa vedi tu:</strong> la scheda elenca ogni link con il suo stato (Attivo, Scaduto, Ritirato, Sostituito, Bloccato o Contratto chiuso) e quante volte è stato aperto, e mostra i loro messaggi e le loro conferme. Il referente legale del contratto (o, se manca, il gruppo Legale) riceve un'email ogni volta che la controparte carica un file, scrive o dà il suo accordo.</p>
    <div class="callout callout-info">
        <strong>Protezioni integrate:</strong> i codici scadono dopo 10 minuti e sono limitati a 5 all'ora; 20 codici errati bloccano il link. Inviare un link più recente alla stessa persona sostituisce quello precedente. Puoi ritirare un link in qualsiasi momento. I caricamenti si interrompono quando il contratto è Pronto per la firma, e tutti i link smettono di funzionare quando il contratto è firmato, scaduto o risolto.
    </div>
</div>

<div class="doc-section" id="legal-nda">
    <h2>NDA self-service <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Approvvigionamento, Cyber TPRM e ufficio legale possono invitare un'altra azienda a un accordo di riservatezza (NDA) reciproco prima che diventi un fornitore. Non servono né una scheda fornitore né un account. Un amministratore lo attiva in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span> &rarr; <span class="field-label">NDA self-service</span>. La pagina si apre da Contratti (CLM) con <span class="btn-label">Accordi NDA</span>.</p>
    <h3>Pubblicare un modello (ufficio legale)</h3>
    <ol class="steps">
        <li>Assegna il ruolo <strong>Authorized Signers</strong> alla persona che firma per la tua azienda.</li>
        <li>Aggiungi il testo iniziale consigliato, oppure un tuo file Word con i campi elencati, per esempio <code>{{their_company}}</code>. Fai esaminare il testo dai tuoi legali.</li>
        <li>Un'altra persona dell'ufficio legale apre il file Word e lo pubblica. Nessuno può pubblicare un modello che ha aggiunto.</li>
    </ol>
    <p>Un testo pubblicato non cambia mai; aggiungi invece una nuova revisione. <strong>Archivia</strong> blocca i nuovi inviti e lascia concludere quelli aperti. <strong>Ritira</strong> ferma subito quelli aperti, e con quel testo non viene più inviato nulla per la firma.</p>
    <h3>Invitare un'azienda</h3>
    <p>Inserisci il nome e l'email di lavoro del referente, scegli lo scopo e crea l'invito. L'invito viene inviato via email, e il link viene mostrato una sola volta per copiarlo. Funziona per 14 giorni e solo con il codice che inviamo via email al referente. Tu vedi i tuoi inviti; l'ufficio legale li vede tutti.</p>
    <h3>Che cosa fa l'altra azienda</h3>
    <p>Conferma il codice, inserisce la propria ragione sociale e il proprio indirizzo, legge l'accordo e lo accetta. Se il referente firma per l'azienda e non è stato modificato nulla, l'NDA passa direttamente alla firma. Accettare il testo non è una firma: ogni firmatario riceve un link e un codice separati. Prima di firmare, il nostro firmatario conferma i dati inseriti dall'altra azienda.</p>
    <p>Tutto il resto passa prima dall'ufficio legale: una modifica, che l'altra azienda fa nel browser o in Word, una domanda o un altro firmatario. Lo stesso accade quando una regola di approvazione riguarda gli NDA o è richiesta una revisione finale. Un NDA firmato è un contratto come ogni altro e può essere collegato a un fornitore in seguito.</p>
    <h3>Un link riutilizzabile</h3>
    <p>Un amministratore può anche attivare <span class="field-label">Link NDA riutilizzabile</span> in Funzionalità. L'ufficio legale crea poi un link nella pagina NDA, per un sito web o una firma e-mail. Qualsiasi azienda può usarlo per richiedere un NDA. La pagina non mostra alcun accordo né nomi.</p>
    <p>Il visitatore inserisce nome, e-mail di lavoro, azienda e l'e-mail di lavoro della persona con cui parla nella tua azienda, e conferma il codice che inviamo via e-mail. La richiesta resta poi in attesa nella pagina NDA. L'ufficio legale vede tutte le richieste; la persona indicata vede la propria, se può inviare NDA. Verifica di conoscere l'azienda: è confermato solo l'indirizzo e-mail. <span class="btn-label">Invia l'invito</span> avvia un normale invito e <span class="btn-label">Scarta, non inviare nulla</span> chiude la richiesta. Le nuove richieste vengono segnalate via e-mail alla persona indicata, o all'ufficio legale, al massimo una volta all'ora. L'e-mail deve essere attiva. Il numero di richieste per casella di posta, per indirizzo di rete e per giorno è limitato, e le richieste che nessuno ha confermato vengono eliminate dopo due giorni, quelle già gestite dopo 90 giorni.</p>
</div>

<div class="doc-section" id="employee-ndas">
    <h2>Accordi di riservatezza dei dipendenti <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>HR può chiedere a un dipendente di leggere e firmare un accordo di riservatezza su una pagina privata. Un amministratore attiva <span class="field-label">Accordi di riservatezza dei dipendenti</span> in Admin &rarr; Funzionalità. Nessuno può usarlo finché qualcuno non ha il gruppo <strong>HR</strong> o <strong>Employment Legal</strong>, che si assegnano sull'account dell'utente come ogni altro gruppo. Amministratori e Legale non entrano automaticamente.</p>
    <p>Il Legale del lavoro aggiunge il testo dell'accordo nella pagina Accordi di riservatezza dei dipendenti: un proprio file Word o il testo iniziale consigliato. Indica il datore di lavoro, gli stati in cui il testo può essere usato e cosa possono fare i dipendenti: solo domande, anche commenti o anche proposte di modifica. Una seconda persona del Legale del lavoro lo pubblica. <strong>Fai rivedere il testo dal tuo avvocato del lavoro per ogni stato in cui lo usi.</strong> Il testo consigliato è un punto di partenza, non una consulenza legale.</p>
    <ol class="steps">
        <li>HR invia l'invito per e-mail.</li>
        <li>Il dipendente conferma chi è con un codice via e-mail o, se il single sign-on è configurato, con l'account aziendale. Questo non dà accesso al resto di FairTPRM.</li>
        <li>Il dipendente controlla nome, qualifica e reparto e sceglie lo stato in cui lavora. Il single sign-on compila ciò che conosce e nulla si blocca se non invia niente. HR vede cosa è stato cambiato.</li>
        <li>Il dipendente legge l'accordo, può scaricarlo e firma digitando il proprio nome. Entrambe le parti ricevono un PDF sigillato con un certificato.</li>
    </ol>
    <p>Una domanda, un commento o una modifica proposta ferma la firma finché il Legale del lavoro non risponde. HR vede che qualcosa è aperto, non cosa è stato scritto. Quando il testo cambia, il dipendente lo rilegge prima di firmare. Se nessun testo copre lo stato, il Legale del lavoro viene avvisato.</p>
    <p>Gli accordi sono cifrati e non compaiono altrove: né nei contratti, né nella ricerca, nei report o nell'API. Nessuno vede il proprio dall'interno. In caso di emergenza un amministratore può chiedere alcune ore di accesso in lettura con un motivo scritto. Il Legale del lavoro viene avvisato subito e ogni NDA aperto viene registrato.</p>
</div>

<div class="doc-section" id="legal-clm-final-review">
    <h2>Revisione finale prima della firma</h2>
    <p>Il riquadro <span class="field-label">Revisione finale</span> è l'ultimo controllo della versione più recente prima che venga inviata per l'accordo o la firma. Richiede che la revisione con IA sia attiva. Cerca modifiche e commenti irrisolti, segnaposto e note di redazione rimasti nel testo, clausole del playbook mancanti o peggiorate, e importi, date, definizioni, riferimenti incrociati e nomi delle parti che non corrispondono tra loro. L'ufficio legale può anche saltarla: apra <strong>Saltare la revisione finale e inviare vN alla firma così com'è</strong>, indichi un motivo e la versione più recente viene bloccata per la firma. Le revisioni vengono accettate in una copia pulita. Le approvazioni richieste restano necessarie e il motivo resta nella cronologia.</p>
    <ol class="steps">
        <li>Esegui la revisione finale sulla versione più recente. Può richiedere alcuni minuti.</li>
        <li>Esamina l'elenco dei punti da rimandare. Ogni voce può essere trasformata in revisioni tracciate con <span class="btn-label">Redigi le modifiche</span>.</li>
        <li>Carica o crea una nuova versione ed esegui di nuovo la revisione finché il riquadro non indica che la versione è pronta.</li>
    </ol>
    <p>In <span class="menu-label">Impostazioni CLM</span> l'ufficio Legale può richiedere una revisione finale superata prima di Pronto per la firma. È comunque possibile saltarla indicando un motivo scritto, che viene registrato nel registro attività.</p>
    <h3>Modificare nel browser</h3>
    <p>Non serve una licenza di Word. Nella scheda Versioni, <span class="btn-label">Modifica nel browser</span> apre la versione Word più recente in un editor nella pagina. Possono usarlo solo le persone assegnate al contratto: i suoi responsabili, chi ha il diritto di modifica e chi è nel suo elenco di accesso, e solo finché il contratto può essere modificato. L'altra parte non accede mai a questa pagina: un link sicuro può darle un editor proprio (vedi la condivisione di un contratto con la controparte). Le revisioni sono sempre attive e non possono essere disattivate. <span class="btn-label">Salva come nuova versione</span> conserva tutte le versioni precedenti. Durante Acquisizione e Redazione può usarlo anche qualsiasi membro degli acquisti che possa aprire il contratto, e così un membro degli acquisti a cui è chiesta l'approvazione, finché non decide.</p>
    <p>Può cambiare testo e formattazione, aggiungere e risolvere commenti e vedere le modifiche dell'altra parte. Accetti o rifiuti le modifiche nella pagina del contratto. Immagini, collegamenti, nuove tabelle, nuovi elenchi e note a piè di pagina qui non sono possibili; per questi usi Word. Se qualcuno aggiunge una versione durante la modifica, il salvataggio viene rifiutato e nulla va perso: scelga File &gt; Create a Copy per conservare il lavoro. I Suoi commenti restano interni finché non li condivide.</p>
    <h3>Cronologia &amp; Le mie attività CLM</h3>
    <p>Sotto il titolo di un contratto, <strong>Cronologia</strong> mostra ogni passaggio con la data e la durata, e chi attende ora il contratto: persone del tuo team, l'altra parte o entrambi. Se la persona ha un'immagine del profilo, viene mostrata. L'altra parte non la vede mai. Sopra, <strong>Passo successivo</strong> indica l'unica cosa da fare adesso, con un collegamento; quando prima deve agire qualcun altro, dice chi. Le schede mostrano una parte del contratto alla volta e <strong>Mostra tutto</strong> mostra l'intera pagina. Dove si sceglie una persona, digiti parte del nome o dell'e-mail e la selezioni dall'elenco.</p>
    <p><strong>Le mie attività CLM</strong>, nella barra laterale, elenca ciò che ti attende nei contratti: approvazioni, firme, risposte da esaminare, prossimi passi dei contratti di cui sei responsabile e rinnovi da decidere entro 30 giorni. Funziona senza e-mail. Apri un'attività per svolgerla; lascia l'elenco quando il lavoro è fatto. Chi gestisce i contratti vede anche il lavoro senza un responsabile attivo. Il numero accanto a <span class="menu-label">Contratti (CLM)</span> nel menu indica quanti contratti attendono la sua approvazione o revisione.</p>
</div>

<div class="doc-section" id="legal-clm-approval-rules">
    <h2>Regole e passaggi di approvazione <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Le regole di approvazione stabiliscono chi deve approvare un contratto prima che possa essere firmato. Sono gestite nella pagina Contratti in <span class="menu-label">Impostazioni CLM</span> &rarr; <span class="menu-label">Regole di approvazione</span> dalle persone che gestiscono i contratti. Senza regole, l'ufficio Legale sceglie gli approvatori nel riquadro <span class="field-label">Approvazioni</span> di un contratto, e l'approvazione è necessaria solo dopo che è stata richiesta. L'ufficio legale può anche chiedere a chiunque per nome, ad esempio al responsabile di business. Chi non ha un ruolo sui contratti accede solo a quel contratto, per leggerlo nel browser e decidere; agli auditor non si può chiedere. L'accesso termina quando si chiude la sua attività di approvazione: decide, la richiesta viene rifiutata o ritirata, oppure si aggiunge una versione più recente. Per mantenere qualcuno sul contratto, seleziona <span class="field-label">Mantieni l'accesso così concesso dopo la chiusura dell'attività</span> quando chiedi, oppure fai clic su <span class="btn-label">Mantieni accesso</span> nella scheda di accesso. Chi ha chiesto l'approvazione riceve l'esito via e-mail.</p>
    <p>Una regola si legge così: i contratti di <em>un tipo</em> (o di qualsiasi tipo) con un valore di <em>almeno un importo</em> (o di qualsiasi importo) richiedono l'approvazione di <em>una persona indicata per nome</em>, oppure di <em>un qualsiasi membro di un gruppo</em>, in <em>un passaggio</em> da 1 a 5.</p>
    <ol class="steps">
        <li>Nella scheda Regole di approvazione, in Aggiungi una regola, dai alla regola un <span class="field-label">Nome</span>, poi scegli il <span class="field-label">Tipo di contratto</span>, l'importo (<span class="field-label">Valore di almeno</span>) e la sua <span class="field-label">Valuta</span>, il <span class="field-label">Passaggio</span> e chi approva (<span class="field-label">Approvazione di</span>: una persona o un gruppo). Poi fai clic su <span class="btn-label">Aggiungi regola</span>.</li>
        <li>Quando qualcuno chiede l'approvazione di una versione, il modulo elenca le regole applicabili e chi può rispondere per ciascuna. Per ogni regola deve essere indicato un approvatore.</li>
        <li>I passaggi si svolgono in ordine. Gli approvatori dello stesso passaggio vengono interpellati insieme. Un passaggio successivo viene interpellato, e può decidere, solo quando il passaggio precedente è concluso.</li>
        <li>Quando tutti i passaggi hanno approvato, la versione può essere bloccata per la firma.</li>
    </ol>
    <h3>Che cosa garantiscono le regole</h3>
    <ul>
        <li><strong>Una regola non può essere saltata.</strong> Senza un approvatore per ogni regola la richiesta viene rifiutata, il richiedente non può rispondere per una regola, e ritirare un pacchetto non elimina ciò che una regola richiede.</li>
        <li><strong>Un valore sconosciuto conta come superiore all'importo.</strong> Un contratto senza valore, o con un valore in una valuta diversa da quella della regola, viene trattato come se richiedesse l'approvazione.</li>
        <li><strong>L'approvazione è legata alle condizioni.</strong> Copre la versione esatta e il tipo, il valore e la valuta del contratto. Quando uno di questi cambia, il pacchetto non conta più e l'approvazione viene chiesta di nuovo. Lo stesso vale quando cambia il fornitore del contratto o viene registrato un nuovo rischio per lui.</li>
        <li><strong>Controllate due volte.</strong> Le regole vengono verificate quando la versione viene bloccata per la firma e di nuovo quando viene inviata per la firma (firma elettronica integrata, DocuSign o Acrobat Sign), in base al contratto e alle regole in vigore in quel momento.</li>
        <li><strong>I sostituti mantengono il posto.</strong> Il sostituto di un approvatore che se n'è andato subentra nello stesso passaggio e nella stessa regola.</li><li><strong>Una persona diversa per regola, se lo desideri.</strong> Chi appartiene a due gruppi può rispondere a due regole. Attiva <span class="field-label">Ogni regola richiede una persona diversa</span> nella scheda delle regole di approvazione per impedirlo.</li>
    </ul>
    <p>L'aggiunta, la disattivazione e l'eliminazione di una regola vengono scritte nel registro di audit.</p>
</div>

<div class="doc-section" id="legal-contract-signature">
    <h2>Firma elettronica</h2>
    <p>Quando un contratto è <strong>Pronto per la firma</strong>, il Legale può inviare la versione bloccata a tutte le persone che devono firmare, sia della nostra parte sia della controparte. I firmatari non hanno bisogno di un account. L'unica eccezione è chi viene scelto come firmatario autorizzato, che accede e conferma con la propria password. Quando l'ultima persona firma, FairTPRM aggiunge un certificato di completamento, sigilla il PDF e porta il contratto allo stato <strong>Firmato</strong>.</p>
    <ol class="steps">
        <li>Porta il contratto allo stato <span class="field-label">Pronto per la firma</span>. In questo modo si blocca la versione da firmare (che non deve contenere revisioni, commenti o testo nascosto).</li>
        <li>Nel riquadro <span class="field-label">Firme</span>, aggiungi ogni firmatario: nome, email e, facoltativamente, qualifica, azienda e parte (la nostra o la controparte). Per la nostra parte puoi scegliere invece un <a href="#legal-clm-signing-authorities">firmatario autorizzato</a>. Al massimo 10 firmatari.</li>
        <li>Scegli se devono firmare <strong>uno dopo l'altro</strong> nell'ordine indicato oppure tutti insieme, per quanti giorni la richiesta resta aperta (da 1 a 60, predefinito 30) e un messaggio facoltativo.</li>
        <li>Fai clic su <span class="btn-label">Invia per la firma</span>. Ogni firmatario di turno riceve un'email con il proprio link. I link vengono mostrati anche a te <strong>una sola volta</strong>, da copiare nel caso in cui un'email non arrivi.</li>
    </ol>
    <p><strong>Prima dell'invio,</strong> l'app confronta il PDF da firmare con il testo del file Word. Le parole presenti solo in uno dei due, ad esempio da un campo o dall'etichetta di un elenco, sono elencate sopra il pulsante di invio; controllale e spunta la casella per inviare. La maggior parte dei contratti non mostra alcun elenco.</p>
    <p><strong>Un promemoria</strong> compare nella scheda Firme quando un'assicurazione richiesta da questo contratto manca, è insufficiente o è scaduta, oppure quando il testo contiene ancora indirizzi fittizi come name@company.example. Può comunque inviare. Anche la revisione finale segnala gli indirizzi fittizi. Una copia pulita viene bloccata solo se riporta esattamente lo stesso testo della versione da cui è stata creata.</p>
    <h3>Cosa fa un firmatario</h3>
    <ol class="steps">
        <li><strong>Conferma la propria identità:</strong> all'apertura del link viene richiesto un codice di 6 cifre, inviato al firmatario via email. Un link inoltrato è inutile senza accesso alla sua casella di posta.</li>
        <li><strong>Accetta di firmare elettronicamente:</strong> legge una breve informativa sul consenso (documenti e firme elettronici, copia cartacea su richiesta, come revocare il consenso) e spunta una casella.</li>
        <li><strong>Apre il documento:</strong> il PDF da firmare si apre in una nuova scheda del browser. Non è possibile firmare prima di averlo aperto.</li>
        <li><strong>Firma:</strong> digita il proprio nome completo (e, facoltativamente, il proprio ruolo) e spunta una casella per confermare che intende firmare questo documento, identificato dalla sua impronta. Può anche <strong>rifiutare</strong>, indicando un motivo.</li>
    </ol>
    <p>Tutti firmano lo stesso PDF. La sua impronta SHA-256 viene registrata all'invio della richiesta e confermata da ogni firmatario, quindi nessuno può firmare un file diverso.</p>
    <h3>La copia firmata</h3>
    <p>Dopo l'ultima firma, FairTPRM redige un <strong>Certificato di completamento</strong> che elenca ogni firmatario, la sua email, quando si è verificato, ha dato il consenso, ha aperto e firmato, il nome che ha digitato, il suo indirizzo IP e browser, e l'impronta del documento. Il certificato viene allegato in coda all'accordo o conservato come documento separato: l'impostazione predefinita si configura in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>, e l'ufficio Legale può scegliere diversamente su un singolo contratto. Il PDF viene poi sigillato con una firma digitale: qualsiasi modifica successiva risulta non valida nel pannello delle firme di un lettore PDF. I firmatari e l'ufficio Legale ricevono via email un link alla copia firmata, e l'ufficio Legale può scaricarla, insieme al PDF inviato, dal riquadro Firme.</p><p>Se una copia firmata registrata indica che un emittente di certificati non è nell'elenco, Legal può ricontrollare i certificati dopo un aggiornamento.</p>
    <p><strong>Marca temporale attendibile facoltativa:</strong> un amministratore può configurare un server di marcatura temporale (RFC 3161) in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>. Ogni copia firmata riporta allora anche una marca temporale di quel server, che prova quando è stata firmata indipendentemente da questo sistema. Se il server non è raggiungibile, le firme restano valide e l'ufficio Legale può ritentare la sigillatura dal riquadro Firme.</p>
    <h3>Dove vanno le firme nel documento</h3>
    <p>I tag di firma già presenti nel documento vengono rilevati e utilizzati. Per posizionare i campi manualmente, apri <span class="field-label">Posiziona i campi firma</span> su un contratto Pronto per la firma e trascina Firma, Iniziali, Nome, Qualifica, Data di firma, Azienda o Email sulla pagina per ogni firmatario. Il firmatario 1 è la riga 1 dell'elenco dei firmatari. Chi non ha un campo firma in una pagina delle firme aggiunta dopo il documento.</p>
    <h3>Firmato altrove</h3>
    <p>Per un contratto firmato su carta o con un altro servizio, usa <span class="field-label">Registra come firmato altrove</span> nel riquadro Firme e carica il PDF firmato esattamente come è stato consegnato. Le sue firme digitali vengono controllate, il contratto passa allo stato Firmato e la copia viene archiviata con il fornitore.</p>
    <h3>Monitoraggio e modifiche</h3>
    <p>La scheda Firme mostra il passaggio raggiunto da ogni firmatario (invitato, ha aperto il link, ha verificato l'identità, ha accettato, ha aperto il documento, ha firmato, ha rifiutato, bloccato). Il Legale riceve un'email quando qualcuno firma, rifiuta o blocca il proprio link. Il Legale può inviare a un firmatario un nuovo link (quello precedente smette di funzionare e un link bloccato viene sbloccato) oppure ritirare l'intera richiesta indicando un motivo. Se il contratto esce dallo stato Pronto per la firma, una richiesta aperta viene ritirata automaticamente. Una richiesta rifiutata, ritirata o scaduta può essere sostituita da una nuova.</p>
    <div class="callout callout-info">
        <strong>Protezioni integrate:</strong> solo le persone che gestiscono i contratti possono inviare, inviare di nuovo o ritirare una richiesta. Si tratta del Legale e, con la politica di accesso Small team, anche degli amministratori. I link vengono conservati solo come impronte. I codici scadono dopo 10 minuti e sono limitati a 5 all'ora; 20 codici errati bloccano il link. Ogni passaggio (invio, richiesta del codice, verifica, consenso, apertura del documento, firma, rifiuto, ritiro, completamento, download) viene registrato nel registro attività a prova di manomissione del contratto.
    </div>
    <div class="callout callout-warning">
        <strong>Sul valore legale:</strong> si tratta di una firma elettronica semplice, riconosciuta negli Stati Uniti dall'ESIGN Act e dall'UETA e nell'UE dal regolamento eIDAS. Alcuni documenti (ad esempio determinati atti immobiliari, di diritto di famiglia o notarili, oppure contratti che richiedono una firma elettronica qualificata) non possono essere firmati in questo modo. In caso di dubbio, rivolgiti al tuo consulente legale.
    </div>
</div>

<div class="doc-section" id="legal-clm-signing-authorities">
    <h2>Firmatari autorizzati e Firme in sospeso</h2>
    <p>Un <strong>firmatario autorizzato</strong> firma i contratti per la tua azienda all'interno dell'app, senza link via email. Il gruppo esiste solo mentre il CLM è attivo.</p>
    <h3>Configurazione</h3>
    <ol class="steps">
        <li>Un amministratore aggiunge la persona al gruppo <strong>Authorized Signers</strong> in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti</span> con il pulsante <span class="btn-label">Gruppi</span>.</li>
        <li>Quando l'ufficio Legale invia un contratto per la firma, sceglie la persona nell'elenco <span class="field-label">Firmatario autorizzato</span> di un firmatario della nostra parte.</li>
    </ol>
    <h3>Firmare un contratto</h3>
    <ol class="steps">
        <li>Ricevi un'email e <span class="menu-label">Firme in sospeso</span>, in cima alla tua barra laterale, mostra un conteggio. Aprilo.</li>
        <li>La prima volta, fai clic su <span class="btn-label">Configura la mia firma</span>: digitala, disegnala o carica un'immagine. Viene conservata crittografata e inserita in ogni contratto che firmi.</li>
        <li>Fai clic su <span class="btn-label">Esamina e firma</span>, quindi apri e leggi il documento. Non puoi firmare prima di averlo aperto.</li>
        <li>Inserisci la tua password, e il codice dell'app di autenticazione se ne usi una, quindi fai clic su <span class="btn-label">Firma il contratto</span>. Puoi anche rifiutare.</li>
    </ol>
    <p>Vedi solo i contratti che ti sono stati assegnati. Ripetute password errate bloccano la richiesta; l'ufficio Legale può inviarla di nuovo.</p>
    <p><strong>Contratti che hai firmato</strong> elenca tutti i contratti che hai firmato nell'app. Apri lì la copia finale; finché non hanno firmato tutti, ottieni il documento che hai firmato. Ogni apertura viene annotata nel registro attività del contratto.</p>
</div>

<div class="doc-section" id="legal-clm-docusign">
    <h2>Connettore DocuSign <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>La versione bloccata per la firma può essere inviata tramite il tuo account DocuSign invece che con la firma elettronica integrata. L'invio usa gli stessi controlli, la stessa versione bloccata ed esattamente lo stesso PDF. I firmatari ricevono l'email di DocuSign e firmano lì. Quando la busta è completata, FairTPRM scarica il PDF combinato (documenti e certificato di completamento), lo conserva byte per byte, lo controlla come qualsiasi copia firmata, lo archivia con il fornitore e porta il contratto allo stato <strong>Firmato</strong>.</p>
    <h3>Collegare il tuo account DocuSign</h3>
    <p>Un amministratore esegue questa operazione una sola volta, nella pagina Contratti in <span class="menu-label">Impostazioni CLM</span> &rarr; <span class="menu-label">DocuSign</span>. Serve un account DocuSign con accesso API; un account sviluppatore gratuito è sufficiente per una prova.</p>
    <ol class="steps">
        <li><strong>Crea un'app.</strong> In DocuSign, apri <span class="menu-label">Apps and Keys</span> e aggiungi un'app. Se DocuSign chiede il tipo di integrazione, scegli quello per un'integrazione usata dalla tua organizzazione (indicato come <em>Private custom integration</em>), non un tipo per partner o rivenditori. Copia la <strong>chiave di integrazione</strong> dell'app.</li>
        <li><strong>Aggiungi una coppia di chiavi.</strong> Nell'app, sotto Service Integration, genera una coppia di chiavi RSA e copia subito la <strong>chiave privata</strong>: DocuSign la mostra una sola volta. Non serve alcuna chiave segreta.</li>
        <li><strong>Aggiungi un URI di reindirizzamento.</strong> Nell'app, aggiungi l'indirizzo della tua pagina Impostazioni CLM (mostrato nella scheda DocuSign) come URI di reindirizzamento. Viene usato solo per il passaggio di consenso qui sotto.</li>
        <li><strong>Trova l'ID utente.</strong> Nella pagina Apps and Keys, copia lo <strong>User ID</strong> dell'utente DocuSign a nome del quale vengono inviati i contratti.</li>
        <li><strong>Inserisci i valori.</strong> Nella scheda DocuSign, seleziona <span class="field-label">Usa DocuSign per le firme</span>, scegli l'<span class="field-label">Ambiente</span> (Sviluppatore (demo) o Produzione), inserisci la <span class="field-label">Chiave di integrazione</span>, l'<span class="field-label">ID utente del mittente</span> e la <span class="field-label">Chiave privata RSA della chiave di integrazione</span>, e fai clic su <span class="btn-label">Salva e prova</span>. La connessione viene testata subito.</li>
        <li><strong>Concedi il consenso una volta.</strong> Il primo test risponde che è richiesto il consenso. Fai clic su <span class="btn-label">Apri la pagina di consenso di DocuSign</span>, accedi come quell'utente DocuSign (o come amministratore DocuSign) e accetta. Torni a Impostazioni CLM, che testa di nuovo la connessione e mostra il risultato.</li>
    </ol>
    <p>La chiave privata, la chiave di Connect e il token di accesso vengono archiviati cifrati e non vengono mai più mostrati. Il server deve poter raggiungere <code>account.docusign.com</code> (produzione) o <code>account-d.docusign.com</code> (sviluppatore) e <code>*.docusign.net</code> tramite HTTPS.</p>
    <h3>Facoltativo: messaggi di stato da DocuSign (Connect)</h3>
    <p>Senza questa opzione, un processo pianificato (<span class="field-label">CLM DocuSign Status</span>, ogni 15 minuti) legge ogni busta aperta. Con questa opzione, DocuSign comunica a FairTPRM una firma entro pochi secondi. Il tuo indirizzo FairTPRM deve essere raggiungibile da Internet tramite HTTPS.</p>
    <ol class="steps">
        <li>In DocuSign, apri le pagine di amministrazione, poi <span class="menu-label">Integrations</span> &rarr; <span class="menu-label">Connect</span> &rarr; <span class="menu-label">Connect Keys</span>, e aggiungi una chiave segreta. Copiala subito.</li>
        <li>Nella scheda DocuSign, inseriscila come <span class="field-label">Chiave HMAC di Connect</span> e seleziona <span class="field-label">Ricevi i messaggi di stato da DocuSign (Connect)</span>.</li>
    </ol>
    <p>In DocuSign non serve alcuna configurazione di Connect: ogni busta porta con sé l'indirizzo a cui inviare la notifica. Un messaggio viene accettato solo quando la sua firma HMAC-SHA256 corrisponde alla chiave archiviata, un messaggio ripetuto viene gestito una sola volta, e nulla di ciò che un messaggio contiene viene preso per vero: fa soltanto in modo che FairTPRM legga quella busta da DocuSign.</p>
    <h3>Inviare e seguire una busta</h3>
    <ol class="steps">
        <li>Blocca la versione per la firma e aggiungi i firmatari, come per la firma elettronica integrata.</li>
        <li>In <span class="field-label">Invia con</span>, scegli <strong>DocuSign</strong>, poi fai clic su <span class="btn-label">Invia per la firma</span>. I campi firma derivano dagli spazi per la firma presenti nel documento; un firmatario che non ne ha uno riceve un campo in fondo all'ultima pagina. I firmatari firmano in ordine oppure tutti insieme, e la busta scade dopo il numero di giorni che hai scelto.</li>
        <li>La scheda Firme mostra lo stato della busta. Il Legale può leggere lo stato su richiesta oppure annullare la busta con una motivazione. Lo stato si può rileggere dopo un minuto.</li>
    </ol>
    <ul>
        <li>Nessuna busta viene inviata due volte: quando una risposta di DocuSign va persa, la busta viene cercata prima di inviare di nuovo qualsiasi cosa.</li>
        <li>Le buste rifiutate, annullate e scadute si chiudono con la motivazione e lasciano il contratto pronto per essere inviato di nuovo.</li>
        <li>Mentre una busta è in corso, il contratto non può essere sbloccato, inviato di nuovo o registrato come firmato altrove. Annulla prima la busta.</li>
    </ul>
    <div class="callout callout-warning">
        <strong>Limiti di questa versione:</strong> un solo PDF per busta, nessuna firma incorporata (embedded signing) e nessun modello DocuSign. Il passaggio da un account sviluppatore alla produzione segue la revisione di go-live dell'app prevista da DocuSign.
    </div>
    <p>DocuSign è un marchio di Docusign, Inc. FairTPRM non è affiliato a Docusign, Inc. né è da essa approvato.</p>
</div>

<div class="doc-section" id="legal-clm-acrobat-sign">
    <h2>Connettore Adobe Acrobat Sign <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>La versione bloccata può essere inviata anche tramite il tuo account Acrobat Sign. Funziona come il connettore DocuSign: gli stessi controlli, lo stesso PDF, e la copia firmata con il relativo report di audit torna nel contratto, che passa allo stato <strong>Firmato</strong>. Solo il mittente ha bisogno di una licenza Acrobat Sign.</p>
    <h3>Connessione del tuo account (amministratori)</h3>
    <ol class="steps">
        <li>In Acrobat Sign, apri le applicazioni API del tuo account e crea un'applicazione per il tuo account (domain: Customer).</li>
        <li>Nel riquadro <span class="field-label">Adobe Acrobat Sign</span> in <span class="menu-label">Impostazioni CLM</span>, copia l'indirizzo di reindirizzamento e inseriscilo nelle impostazioni OAuth dell'applicazione. Attiva gli ambiti (scope) elencati nel riquadro, ciascuno con il modificatore "self".</li>
        <li>Inserisci l'<span class="field-label">ID applicazione (client ID)</span> e il <span class="field-label">Segreto client</span> nel riquadro, seleziona <span class="field-label">Usa Acrobat Sign per le firme dei contratti</span> e salva.</li>
        <li>Fai clic su <span class="btn-label">Connetti ad Acrobat Sign</span>, accedi come l'utente a nome del quale vengono inviati i contratti e autorizza l'applicazione.</li>
    </ol>
    <div class="callout callout-info">
        <strong>La pagina di accesso segnala una richiesta non valida?</strong> Il tuo account potrebbe trovarsi su un indirizzo proprio. Copia l'indirizzo mostrato nel tuo browser dopo l'accesso ad Acrobat Sign, per esempio <code>secure.na4.adobesign.com</code>, in <span class="field-label">Indirizzo di accesso dell'account (facoltativo)</span>, salva e connetti di nuovo.
    </div>
    <h3>Invio e monitoraggio di un accordo</h3>
    <ol class="steps">
        <li>Blocca la versione per la firma, aggiungi i firmatari e scegli <strong>Acrobat Sign</strong> in <span class="field-label">Invia con</span>.</li>
        <li>I firmatari ricevono l'email di Acrobat Sign e firmano lì. Il processo <span class="field-label">CLM Acrobat Sign Status</span> legge lo stato ogni 15 minuti, oppure entro un minuto quando attivi i messaggi di stato (webhook) nel riquadro.</li>
        <li>Un accordo rifiutato, annullato o scaduto viene chiuso e lascia il contratto pronto per un nuovo invio. L'ufficio Legale può annullare un accordo indicando un motivo.</li>
    </ol>
    <p>Adobe e Acrobat Sign sono marchi di Adobe. FairTPRM non è affiliato ad Adobe, né approvato o sponsorizzato da Adobe.</p>
</div>

<div class="doc-section" id="legal-clm-execution-evidence">
    <h2>Prove di firma e correzioni <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>La scheda <span class="field-label">Prove di firma</span> di un contratto mostra come è stato firmato il contratto e quanto bene ciò è dimostrato: sigillato dalla firma elettronica integrata, una copia firmata la cui firma è stata verificata, una copia accettata con una motivazione scritta, oppure nessuna copia registrata. Il Legale può sistemare la registrazione a posteriori. Il file archiviato non viene mai modificato, e ogni azione viene scritta nel registro attività e nel registro di audit con i valori vecchi e nuovi.</p>
    <h3>Registrare la copia firmata in un secondo momento</h3>
    <p>Un contratto firmato o scaduto senza copia firmata registrata (firmato prima che le prove venissero conservate, oppure contrassegnato come firmato con una motivazione) può ricevere il PDF una volta ritrovato. Il file riceve lo stesso controllo della firma di qualsiasi copia firmata altrove, diventa la prova in vigore e viene archiviato con il fornitore. Lo stato e le date del contratto non cambiano.</p>
    <h3>Correggere i dati</h3>
    <p>La data di firma, i firmatari e il riferimento inseriti con una copia firmata altrove possono essere corretti, con una motivazione.</p>
    <h3>Annullare una registrazione errata</h3>
    <p>Quando è la registrazione stessa a essere errata (file sbagliato, contratto sbagliato, una firma senza poteri):</p>
    <ol class="steps">
        <li>Un utente del Legale richiede la rescissione e ne indica la motivazione.</li>
        <li>Un <strong>secondo</strong> utente del Legale la conferma. Chi ha fatto la richiesta non può confermare la propria richiesta; la richiesta può anche essere abbandonata.</li>
        <li>Un contratto firmato torna in <strong>Negoziazione</strong>, sbloccato. Un contratto scaduto o risolto mantiene il suo stato.</li>
    </ol>
    <p>Il file resta registrato, contrassegnato come non più la copia firmata, e la scheda continua a mostrare chi lo ha annullato e perché. In seguito si può registrare una copia corretta.</p>
    <div class="callout callout-info">
        <strong>Sui controlli della firma:</strong> in un PDF firmato si controlla che la firma digitale sia integra e che non ci siano modifiche fatte dopo la firma. I dati di convalida che un servizio di firma aggiunge dopo la propria firma (certificati e risposte di revoca, come in un PDF di DocuSign) non sono una modifica. Una firma integra ma emessa da un'autorità di certificazione che questo server non conosce viene mostrata come valida ma non attendibile.
    </div>
</div>

<div class="doc-section" id="legal-clm-renewals">
    <h2>Rinnovi, comunicazioni e lettere di comunicazione</h2>
    <p>Il riquadro <span class="field-label">Rinnovo e preavviso</span> di un contratto calcola l'ultimo giorno utile per dare preavviso in base alla data di scadenza e al periodo di preavviso.</p>
    <table class="doc-table">
        <tr><th>Tipo di rinnovo</th><th>Cosa succede alla data di fine</th></tr>
        <tr><td><strong>Durata fissa</strong></td><td>Il contratto scade</td></tr>
        <tr><td><strong>Si rinnova automaticamente</strong></td><td>Il contratto passa al periodo successivo, a meno che non sia stata inviata in tempo una comunicazione che vi pone fine</td></tr>
        <tr><td><strong>Evergreen</strong></td><td>Non esiste una data di fine; resta in vigore finché qualcuno non dà preavviso</td></tr>
    </table>
    <h3>Decidere in tempo</h3>
    <ol class="steps">
        <li>Apri <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Contratti (CLM)</span> e scegli la scheda <span class="field-label">Rinnovi</span>. Elenca i contratti firmati con una scadenza nei prossimi 120 giorni, a partire dalla più vicina.</li>
        <li>Apri il contratto e registra la decisione: <span class="field-label">Rinnovare</span>, <span class="field-label">Rinegoziare</span> o <span class="field-label">Risolvere</span>. Solo l'ufficio Legale può registrare Risolvere.</li>
        <li>Se il contratto deve terminare, invia la comunicazione e assicurati che sia registrata, come descritto di seguito.</li>
    </ol>
    <p>I responsabili e il richiedente ricevono un'email 120, 90, 60, 30, 14, 7 e 1 giorno prima di un termine di preavviso o di una scadenza. I giorni, e i gruppi informati in aggiunta, si impostano in <span class="menu-label">Impostazioni CLM</span> &rarr; <span class="menu-label">Avvisi di rinnovo</span>. Il processo giornaliero <strong>CLM Renewals</strong> invia gli avvisi e fa passare i contratti al periodo successivo.</p>
    <div class="callout callout-warning">
        <strong>La sola scelta Risolvere non pone fine a un contratto a rinnovo automatico.</strong> Il contratto termina solo quando risulta registrata una comunicazione inviata entro il termine. In sua assenza, il contratto rimane nello stato Firmato e i responsabili vengono informati, affinché l'ufficio Legale possa definirlo.
    </div>
    <h3>Lettere di comunicazione</h3>
    <p>Su un contratto firmato, l'ufficio Legale può fare clic su <span class="btn-label">Scrivi una lettera di comunicazione</span> per un mancato rinnovo, una risoluzione o una rinegoziazione, modificare il testo e poi scegliere come inviarla:</p>
    <ul>
        <li><strong>Inviala via email dall'app.</strong> La lettera viene inviata come PDF e la comunicazione viene registrata con il PDF come prova.</li>
        <li><strong>Inviala personalmente,</strong> poi registra a chi è stata inviata, quando e in che modo.</li>
        <li><strong>Affidala all'ufficio Approvvigionamento.</strong> La invia dalla propria casella di posta e la registra.</li>
    </ul>
    <h3>Comunicazioni inviate</h3>
    <p>L'elenco <span class="field-label">Comunicazioni inviate</span> conserva ogni comunicazione con data, modalità, destinatario e prova, e indica se è stata tempestiva. Una registrazione errata viene annullata con un motivo, mai eliminata.</p>
</div>

<div class="doc-section" id="legal-clm-insurance">
    <h2>Certificati di assicurazione (COI)</h2>
    <p>Il riquadro <span class="field-label">Assicurazioni</span> di un contratto confronta la copertura richiesta dal contratto con il certificato di assicurazione del fornitore. Un certificato assicurativo archiviato a mano nella scheda Documenti del fornitore compare nelle attività Cyber e nei promemoria dei certificati; i suoi massimali non vengono confrontati con il contratto.</p>
    <ol class="steps">
        <li>Nel riquadro, apri <span class="field-label">Assicurazioni richieste da questo contratto</span> e inserisci il massimale minimo per la responsabilità cyber, generale, professionale (E&amp;O) e umbrella. Lascia vuoto ciò che non è richiesto.</li>
        <li>Fai clic su <span class="btn-label">Chiedi al fornitore un certificato di assicurazione</span>. Il fornitore riceve un breve modulo, carica il certificato e inserisce massimali e date.</li>
        <li>Il certificato viene archiviato tra i documenti del fornitore. Il riquadro mostra ciò che è soddisfatto, mancante, insufficiente o scaduto. Quando la piattaforma di IA è attiva, legge anch'essa il certificato; dove i due valori differiscono, vale il massimale inferiore.</li>
    </ol>
    <p>Conta il certificato in vigore oggi. Uno con decorrenza successiva è indicato come presente agli atti. Il processo <strong>COI Expiry Reminders</strong> chiede al fornitore un nuovo certificato 30 giorni prima della scadenza del precedente e invia un'email alle persone impostate in <span class="menu-label">Impostazioni CLM</span>.</p>
</div>

<div class="doc-section" id="legal-clm-terms">
    <h2>Condizioni vigenti e accordi correlati <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Un accordo quadro, un ordine e un emendamento possono dire ciascuno qualcosa di diverso sullo stesso argomento, per esempio entro quanto tempo deve essere segnalato un incidente. Il riquadro <span class="field-label">Condizioni vigenti</span> indica quale regola questo contratto in un giorno scelto e ne cita il passaggio.</p>
    <ol class="steps">
        <li><strong>Registra una condizione.</strong> L'ufficio Legale sceglie la condizione (notifica degli incidenti, notifica delle violazioni, cancellazione dei dati, periodo di preavviso, termini di pagamento, limite di responsabilità, assicurazione cyber, disponibilità, diritti di audit o legge applicabile) e inserisce il valore, la sezione e il passaggio citato.</li>
        <li><strong>Confermala.</strong> Una condizione conta solo dopo che un utente del gruppo Legal l'ha confermata, e solo quando l'accordo è firmato.</li>
        <li><strong>Registra le relazioni tra gli accordi.</strong> Indica che questo accordo modifica, sostituisce, incorpora, rinnova o si applica a un altro. Una condizione ne sostituisce un'altra solo quando una relazione di questo tipo lo stabilisce; altrimenti il riquadro mostra un conflitto invece di tirare a indovinare.</li>
    </ol>
    <p>Il semplice collegamento all'accordo principale (<span class="field-label">Parte di (accordo principale)</span>) in Rinnovo e preavviso serve per la navigazione, per esempio da un ordine al relativo accordo quadro.</p>
</div>

<div class="doc-section" id="legal-clm-obligations">
    <h2>Obblighi dopo la firma <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Un contratto firmato chiede alle persone di fare delle cose: inviare un rapporto di audit ogni anno, comunicarci un incidente entro 48 ore, cancellare i dati alla fine. La scheda Obblighi, nella sezione Condizioni di un contratto firmato, registra chi deve fare che cosa ed entro quando, con il passaggio da cui deriva. L'ufficio legale aggiunge un obbligo a mano oppure lascia che l'IA legga la versione più recente e proponga ciò che trova. Nulla conta finché l'ufficio legale non lo ha verificato, ha scelto un responsabile e lo ha confermato.</p>
    <ul>
        <li><strong>In una data</strong> o <strong>a intervalli regolari</strong> (ogni tanti mesi). Una serie che inizia il 31 usa l'ultimo giorno dei mesi più corti.</li>
        <li><strong>Dopo un evento</strong>, per esempio 48 ore dopo un incidente. L'ufficio legale registra l'evento con un riferimento e l'ora in cui lo abbiamo saputo. Se nessuno conosce ancora l'ora, l'obbligo la chiede e non mostra alcuna scadenza. Il termine può venire anche dalle condizioni vigenti: così una modifica contrattuale cambia da sola la scadenza del lavoro aperto.</li>
        <li>Le ore sono ore reali, anche quando cambia l'ora legale. I giorni lavorativi escludono i fine settimana e le festività elencate in Contratti &rarr; Impostazioni.</li>
    </ul>
    <p>Il responsabile trova l'obbligo in <strong>Le mie attività CLM</strong> e lo comunica come fatto, con un documento come prova quando è richiesto. Non gli serve l'accesso al contratto: vede solo il titolo, la data e il nome del contratto. Per un contratto riservato si può indicare solo chi può aprirlo. Quando l'account del responsabile non è più attivo, subentra il sostituto; senza sostituto viene avvisato l'ufficio legale.</p>
    <p>Una persona dell'ufficio legale che non ha inviato la prova la accetta o la rifiuta. Il lavoro fatto in tempo resta in tempo, anche se viene verificato più tardi. L'ufficio legale può fare a meno di una data fino a un certo giorno, con un motivo; dopo quel giorno è di nuovo aperta. Una modifica chiude la vecchia regola e ne avvia una nuova: ciò che è fatto o scaduto resta com'è. Quando il contratto finisce, proseguono solo gli obblighi indicati come ancora dovuti.</p>
    <p><strong>Legale &rarr; Obblighi</strong> elenca gli obblighi di tutti i contratti che puoi aprire, con esportazione CSV. Un'attività oraria invia ogni promemoria una sola volta: prima della scadenza, quando è scaduto e quando una prova attende la verifica. L'API fornisce le date con <code>GET /contracts/{id}/obligations</code>.</p>
</div>

<div class="doc-section" id="legal-clm-credits">
    <h2>Crediti di servizio per le interruzioni <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Alcuni contratti promettono che un servizio sia disponibile per una certa parte di ogni mese e restituiscono denaro quando non lo è. La scheda Crediti di servizio, nella sezione Condizioni di un contratto firmato, registra questa promessa: la disponibilità, le fasce di credito, il canone, i limiti, i giorni per la richiesta e il passaggio da cui deriva. L'ufficio legale la aggiunge e la conferma. Le nuove condizioni valgono dal mese che inserisci; i mesi chiusi mantengono le condizioni con cui sono stati chiusi.</p>
    <ul>
        <li><strong>Registrare le interruzioni.</strong> Il responsabile del servizio inserisce ogni interruzione con inizio, fine e un riferimento, oppure importa un file CSV. Le interruzioni che si sovrappongono sono contate una sola volta, e lo stesso riferimento conta una sola volta. Il tempo che il contratto esclude, come la manutenzione annunciata, si registra come "non conta", con un motivo.</li>
        <li><strong>Chiudere il mese.</strong> Quando un mese è finito, il responsabile dichiara che la registrazione è completa e lo chiude. Solo allora vengono calcolati la disponibilità e il credito. Un mese che nessuno ha potuto misurare si chiude come "non misurato"; non conta mai come 100 per cento.</li>
        <li><strong>Richiedere e contabilizzare.</strong> L'ufficio legale o l'ufficio acquisti registra la richiesta, la risposta e ciò che è stato ricevuto, ogni volta con un riferimento. Un importo conta come ricevuto solo quando è stato contabilizzato, e nessuno può contabilizzare più di quanto è dovuto. Una registrazione contabile non viene mai modificata: un incasso stornato e una correzione sono registrazioni a sé.</li>
    </ul>
    <p>Al responsabile non serve l'accesso al contratto: vede il servizio, l'obiettivo e le interruzioni, ma nessun importo e nessun passaggio. Un mese chiuso si può riaprire con un motivo, purché non sia stato richiesto o contabilizzato nulla. I mesi si chiudono e il denaro si contabilizza solo a tuo nome, non mentre hai effettuato l'accesso come un'altra persona.</p>
    <p>Quando il contratto dà un ulteriore diritto dopo diversi mesi mancati, l'ufficio legale riceve un'attività per esaminarlo. Il prodotto non pone fine ad alcun contratto e non invia alcuna richiesta da solo, e nessun punteggio o valore di rischio cambia.</p>
    <p><strong>Legale &rarr; Crediti di servizio</strong> elenca ciò che è ancora dovuto, richiesto e ricevuto in ogni valuta per tutti i contratti che puoi aprire, con esportazione CSV. Un'attività oraria invia ogni promemoria una sola volta: un mese da chiudere, un credito da richiedere e gli ultimi sette giorni per richiederlo. L'API fornisce i dati con <code>GET /contracts/{id}/service-credits</code>.</p>
</div>

<div class="doc-section" id="legal-clm-library">
    <h2>Modelli e clausole approvate <span class="new-badge">Novità in 3.1.0</span></h2>
    <p><strong>Legale &rarr; Modelli e clausole</strong> contiene i testi approvati dall'ufficio legale: modelli di contratti interi e singole clausole. Una persona dell'ufficio aggiunge un testo come bozza, una seconda lo legge e lo pubblica. Un testo pubblicato non cambia mai. Una nuova revisione prende il suo posto e la pagina mostra quali contratti hanno usato quale revisione.</p>
    <ul>
        <li><strong>Aggiungere un modello.</strong> Carica un file Word pulito per un tipo di contratto e scrivi un campo come <code>{{name}}</code> dove c'è qualcosa da compilare. I nomi delle due aziende, il titolo, le date e il valore vengono dai dati del contratto. Tutti gli altri campi vengono chiesti, con un'etichetta che l'ufficio legale può cambiare finché il testo è una bozza.</li>
        <li><strong>Iniziare un contratto da un modello.</strong> In un contratto in fase di ricezione o stesura che non ha ancora versioni, scegli "Parti da un modello" nella scheda Versioni, compila i campi e leggi il testo finito. Viene salvato solo il testo che hai letto, come versione 1.</li>
        <li><strong>Aggiungere una clausola approvata.</strong> Quando il contratto ha una versione Word, "Aggiungi una clausola approvata" la inserisce parola per parola, come modifica tracciata in una nuova versione. Indica il numero del paragrafo dopo il quale va messa, o lascia vuoto il campo per metterla prima delle firme.</li>
    </ul>
    <p>Chi può aggiungere una versione a un contratto può usare i testi pubblicati per quel tipo. Il testo si può poi cambiare come ogni altro, quindi ogni contratto passa comunque per le normali revisioni e approvazioni. Il registro delle attività indica il testo e la sua revisione.</p>
    <p>L'ufficio legale può mettere un testo fuori uso, così nessuno può più sceglierlo, o ritirarlo con un motivo quando non avrebbe dovuto essere usato. I contratti che lo contengono restano come sono: apri l'elenco dei contratti sotto il testo e controllali.</p>
</div>

<div class="doc-section" id="legal-clm-term-search">
    <h2>Cercare contratti per condizione <span class="new-badge">Novità in 3.1.0</span></h2>
    <p><strong>Legale &rarr; Cerca per condizione</strong> risponde a domande su tutti i contratti firmati insieme, per esempio chi deve avvisarci di un incidente di sicurezza entro 48 ore. Scelga una condizione, poi un criterio come "al massimo 48" e chi deve farlo. La ricerca usa le condizioni che l'ufficio legale ha registrato e confermato nella pagina del contratto. Non legge i documenti e non cerca gli obblighi.</p>
    <ul>
        <li><strong>Corrispondenze.</strong> La condizione che regola oggi il contratto soddisfa la ricerca. Un ordine senza una propria condizione segue il suo accordo quadro, e una modifica sostituisce ciò che modifica, proprio come nella scheda delle condizioni vigenti.</li>
        <li><strong>Da controllare a mano.</strong> I dati registrati non bastano: indicazioni diverse senza nulla che dica quale prevale, un accordo riservato che non può aprire, un importo in un'altra valuta o nessun responsabile indicato.</li>
        <li><strong>Nessuna condizione confermata.</strong> Non è registrato nulla di confermato. Legga questo elenco come lavoro da fare, non come un "no".</li>
    </ul>
    <p>La ricerca riguarda i contratti in vigore. Selezioni la casella per includere quelli terminati. Vede solo i contratti che può aprire. "CSV" esporta l'elenco visualizzato, con il passaggio citato e la sua posizione, e l'esportazione viene scritta nel registro di audit.</p>
</div>

<div class="doc-section" id="legal-clm-access">
    <h2>Politica di accesso ai contratti <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Un'unica politica stabilisce chi può leggere, esaminare e gestire i contratti. Ogni pagina, elenco, download di file, valore della dashboard, email e chiamata API interroga la stessa politica, quindi una persona non vede mai in un punto ciò che le viene negato in un altro. La imposti nella pagina Contratti in <span class="menu-label">Impostazioni CLM</span> &rarr; <span class="menu-label">Politica di accesso</span>.</p>
    <table class="doc-table">
        <tr><th>Impostazione</th><th>Chi può fare cosa</th></tr>
        <tr><td><strong>Small team</strong> (predefinita)</td><td>Amministratori e Legale gestiscono i contratti. Cyber TPRM legge e commenta. Il Procurement lavora su acquisizione e redazione e legge il resto.</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>I compiti sono separati. Solo il Legale gestisce i contratti. Cyber TPRM legge e commenta. Il Procurement lavora su acquisizione e redazione. Gli auditor leggono. Un account amministratore non ha, di per sé, alcun accesso ai contratti. Una versione può essere bloccata per la firma solo dopo che un pacchetto di approvazione è stato approvato.</td></tr>
    </table>
    <p>Prima che tu cambi l'impostazione, la pagina mostra che cosa comporta il cambiamento per ogni persona. <strong>Restringere</strong> la politica si applica subito. <strong>Allentarla</strong> viene solo proposto: ha effetto quando una seconda persona del gruppo Legale lo conferma. La revisione della politica in vigore viene scritta nel registro attività ogni volta che una versione viene bloccata per la firma.</p>
    <h3>Contratti riservati</h3>
    <p>Un contratto può essere riservato al suo responsabile legale e a un elenco di accesso nominativo, con una motivazione. Per tutti gli altri il contratto viene omesso ovunque: elenchi, conteggi, vista dei rinnovi, accordi collegati, dashboard, suggerimenti di nomi, email di rinnovo e di assicurazione, download di file e API (un token API non raggiunge mai un contratto riservato). Aprendo il suo indirizzo compare un avviso che non nomina nulla.</p>
    <ul>
        <li>Gli approvatori, i delegati e la persona a cui viene affidata una lettera di comunicazione vengono aggiunti automaticamente all'elenco di accesso.</li>
        <li>L'ultima persona che gestisce il contratto non può essere rimossa dall'elenco.</li>
        <li>Una persona senza un ruolo sui contratti può essere aggiunta per leggere un solo contratto.</li>
        <li>Un contratto firmato e riservato lascia una riga nella scheda <strong>Documenti</strong> del fornitore con il tipo e le date: nessun nome e nessun file. In questo modo i colleghi sanno che esiste e possono chiedere di leggerlo.</li>
    </ul>
    <h3>Accesso temporaneo in lettura</h3>
    <p>Ci sono due modi per consentire a una sola persona di leggere un solo contratto fino a una data, al massimo a 30 giorni di distanza:</p>
    <ul>
        <li><strong>Su richiesta:</strong> nella scheda <strong>Documenti</strong> del fornitore, una persona fa clic sulla riga di un contratto riservato e scrive perché ne ha bisogno. Il responsabile legale e l'elenco di accesso ricevono un'email e concedono o rifiutano l'accesso nel riquadro <span class="field-label">Accesso</span> del contratto.</li>
        <li><strong>Su iniziativa:</strong> l'ufficio Legale, l'ufficio Approvvigionamento o un amministratore apre il riquadro <span class="field-label">Accesso</span> di un contratto che può leggere, sceglie la persona, la data di fine e un motivo, quindi fa clic su <span class="btn-label">Concedi accesso in lettura</span>.</li>
    </ul>
    <p>La persona può leggere e scaricare, e non può modificare nulla. L'accesso non può essere trasferito. Termina da solo, oppure prima con <span class="btn-label">Termina ora</span>.</p>
    <h3>Accesso eccezionale</h3>
    <p>Solo un super amministratore può aprire un contratto che non è autorizzato a vedere, e solo indicando un motivo scritto. Questo non funziona mentre un amministratore agisce come un altro utente. L'accesso:</p>
    <ul>
        <li>termina da solo dopo un numero di ore stabilito (4 per impostazione predefinita; da 1 a 24, impostato nel riquadro Politica di accesso);</li>
        <li>viene scritto nel registro attività del contratto e nel registro di audit;</li>
        <li>viene segnalato via email al responsabile legale e all'elenco di accesso;</li>
        <li>resta in un elenco di revisione finché una seconda persona non lo ha esaminato;</li>
        <li>concede solo diritti di lettura, a chi ha un ruolo che non gestisce contratti.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Utile da sapere:</strong> la dashboard mantiene i valori memorizzati nella cache separati per ciascun pubblico, quindi un conteggio non rivela mai l'esistenza di un contratto riservato.
    </div>
</div>

<div class="doc-section" id="legal-clm-account-changes">
    <h2>Compiti sui contratti quando un account cambia <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Quando un account viene disattivato o eliminato (tramite SCIM, da un amministratore o da un'azione pianificata), oppure perde il ruolo richiesto da un compito, FairTPRM si occupa dei compiti di quella persona sui contratti. Un controllo giornaliero rileva le modifiche fatte in qualsiasi altro punto. <strong>Nulla viene riassegnato automaticamente:</strong> una persona del Legale decide chi subentra.</p>
    <table class="doc-table">
        <tr><th>La persona era</th><th>Che cosa succede</th></tr>
        <tr><td>Un approvatore con un'approvazione in sospeso</td><td>L'approvazione viene rilasciata. Il pacchetto di approvazione resta aperto e il contratto non può essere bloccato per la firma finché il Legale non nomina un sostituto o ritira il pacchetto. Le decisioni già prese restano registrate, e il sostituto le vede.</td></tr>
        <tr><td>Il responsabile legale o il responsabile acquisti di un contratto aperto</td><td>Il contratto va in una coda nell'elenco dei contratti. Il Legale nomina il successore nella pagina del contratto.</td></tr>
        <tr><td>Un firmatario che deve ancora una firma nell'applicazione</td><td>La firma va nella stessa coda. Un firmatario non viene mai sostituito dal sistema.</td></tr>
        <tr><td>Titolare di diritti di modifica, di una voce in un elenco di accesso, di una lettera di comunicazione o di una modifica della politica proposta</td><td>Questi vengono ritirati.</td></tr>
    </table>
    <p>Un provider di identità segnala spesso la stessa modifica più di una volta: una segnalazione ripetuta non crea un secondo compito. Riattivare l'account non ripristina nulla; i compiti vengono assegnati di nuovo da una persona. Ogni passaggio viene scritto nel registro attività del contratto e nel registro di audit, e le persone che gestiscono i contratti ricevono un'email per ogni modifica.</p>
</div>

<div class="doc-section" id="legal-clm-import">
    <h2>Importazione di contratti firmati <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>Trasferisci in CLM in un'unica operazione i contratti firmati altrove. Possono importare le persone che gestiscono i contratti.</p>
    <ol class="steps">
        <li>Nella pagina Contratti fai clic su <span class="menu-label">Importa contratti firmati</span>, poi su <span class="btn-label">Scarica il modello (ZIP)</span>. Contiene un file di esempio <code>contracts.csv</code>, un README che spiega ogni colonna e due PDF di esempio.</li>
        <li>Compila <code>contracts.csv</code>, aggiungi i tuoi file PDF e carica lo ZIP. Puoi anche caricare solo il CSV quando la colonna del file contiene link https.</li>
        <li>Fai clic su <span class="btn-label">Controlla il file</span>. L'anteprima mostra ogni riga con il fornitore a cui è stata abbinata, il controllo della firma digitale e gli eventuali elementi da correggere. Non è ancora stato creato nulla. Quando la piattaforma di IA è attiva, <span class="btn-label">Auto Attribution</span> può proporre i fornitori per le righe senza corrispondenza.</li>
        <li>Seleziona la conferma e importa le righe pronte. L'operazione viene eseguita in background.</li>
        <li>I contratti importati arrivano come <strong>inattivi</strong>: li vedono solo tu e gli amministratori. Controllali, poi attiva quelli da conservare. Fino ad allora puoi eliminarli subito.</li>
    </ol>
    <p>Ogni contratto deve avere una data di inizio e una data di fine; solo un contratto evergreen non ha una data di fine. Le date si possono scrivere in vari modi, come 2027-01-31, 1/31/2027 o Jan 31, 2027. Per date come 3/4/2027, scegli al caricamento se viene prima il mese o il giorno. Nemmeno il resto viene ipotizzato: quando mancano la valuta, il tipo di rinnovo, lo stato, l'accesso o la data di firma, l'anteprima te lo chiede e la riga attende la tua risposta.</p>
    <p>Se importi di nuovo lo stesso file, ogni contratto già presente viene saltato.</p>
</div>

<div class="doc-section" id="legal-clm-delete">
    <h2>Eliminazione di un contratto <span class="new-badge">Novità in 3.1.0</span></h2>
    <p>L'eliminazione rimuove un contratto con i suoi file, le versioni, i commenti e la cronologia, e non può essere annullata. Per questo un contratto attivo richiede due persone:</p>
    <ul>
        <li>Quando lo chiede l'ufficio Legale, decide un amministratore.</li>
        <li>Quando lo chiede un amministratore, decide il responsabile legale del contratto o qualcuno dell'ufficio Legale.</li>
        <li>Un super amministratore può eliminare un contratto da solo, indicando un motivo.</li>
    </ul>
    <p>La richiesta richiede un motivo e decade dopo 14 giorni senza una decisione. La seconda persona può respingerla con una nota, e chi l'ha presentata può ritirarla. Un contratto con altri contratti sotto di sé non può essere eliminato finché questi non vengono spostati o rimossi. Viene conservata una registrazione permanente dell'eliminazione, e la copia firmata resta tra i documenti del fornitore.</p>
    <p><strong>Blocco legale:</strong> nella pagina del contratto, chi gestisce i contratti può applicare un blocco indicando la pratica e un motivo. Finché un contratto è bloccato, nessuno può eliminarlo, né eliminare le sue copie firmate nei documenti del fornitore o il fornitore, nemmeno un super amministratore. Un'altra persona, dell'ufficio Legale o un amministratore, rimuove il blocco con un motivo. Chi ha rimosso un blocco non può essere chi elimina il contratto. Un contratto bloccato per più pratiche resta protetto finché tutti i blocchi non sono stati rimossi. Se un contratto bloccato diventa riservato, la sua copia esce come sempre dai documenti del fornitore; la copia firmata resta con il contratto. Il fornitore di un contratto bloccato non può essere cambiato.</p>
</div>

<div class="doc-section" id="legal-clm-settings">
    <h2>Panoramica delle Impostazioni CLM</h2>
    <p>Apri <span class="menu-label">Modulo TPRM</span> &rarr; <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Contratti (CLM)</span> &rarr; <span class="menu-label">Impostazioni CLM</span>, oppure <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni CLM</span>. L'interruttore del modulo stesso, la revisione con IA, il certificato e il server di marcatura temporale si trovano in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>.</p>
    <table class="doc-table">
        <tr><th>Riquadro</th><th>Cosa controlla</th></tr>
        <tr><td><strong>Politica di accesso</strong></td><td>Chi legge, esamina e gestisce i contratti. Vedi <a href="#legal-clm-access">Politica di accesso ai contratti</a></td></tr>
        <tr><td><strong>Regole di approvazione</strong></td><td>Chi deve approvare, in base al tipo e al valore del contratto. Vedi <a href="#legal-clm-approval-rules">Regole e passaggi di approvazione</a></td></tr>
        <tr><td><strong>Avvisi di rinnovo</strong></td><td>Quando vengono inviati gli avvisi, chi altro viene informato e il periodo di rinnovo predefinito</td></tr>
        <tr><td><strong>Email sui certificati di assicurazione</strong></td><td>Chi riceve un'email quando il certificato di un fornitore sta per scadere</td></tr>
        <tr><td><strong>Revisione finale</strong></td><td>Se è necessaria una revisione finale superata prima di Pronto per la firma</td></tr>
        <tr><td><strong>Microsoft 365</strong></td><td>La connessione per Word per il Web. Vedi <a href="#legal-clm-word">Modificare insieme in Word per il Web</a></td></tr>
        <tr><td><strong>DocuSign</strong></td><td>Vedi <a href="#legal-clm-docusign">Connettore DocuSign</a></td></tr>
        <tr><td><strong>Adobe Acrobat Sign</strong></td><td>Vedi <a href="#legal-clm-acrobat-sign">Connettore Adobe Acrobat Sign</a></td></tr>
    </table>
</div>


<!-- ================================================================
     ADMIN PORTAL
     ================================================================ -->
<div class="doc-section" id="admin-pages">
    <h2>Orientarsi nel Portale Admin</h2>
    <p>Fai clic su <span class="menu-label">Amministrazione</span> nella barra laterale, oppure su <span class="btn-label">Admin</span> nella barra superiore. La pagina si apre su <span class="menu-label">Tutte le impostazioni</span>, dove ogni pagina di impostazioni è raggruppata per area. La riga in cima a ogni pagina (Impostazioni &rsaquo; Area &rsaquo; Pagina) indica dove ti trovi. In questa guida, <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni email</span> significa: apri Amministrazione, poi Impostazioni email.</p>
    <table class="doc-table">
        <tr><th>Area</th><th>Pagine</th></tr>
        <tr><td><strong>Piattaforma</strong></td><td><strong>Generale</strong> (nome, branding, lingue, fuso orario, limiti di accesso), <strong>Funzionalità</strong> (interruttori CCPA e CLM), <strong>Impostazioni email</strong>, <strong>Pianificatore</strong> (processi automatici), <strong>Blocco</strong> (firewall web e limiti di frequenza), <strong>Backup del database</strong> *, <strong>Aggiornamenti SQL</strong>, <strong>Registro attività</strong>, <strong>Versione</strong></td></tr>
        <tr><td><strong>Identità e accesso</strong></td><td><strong>Utenti</strong>, <strong>Gruppi ACL</strong>, <strong>Utenti cessati</strong>, <strong>SAML SSO</strong> *, <strong>API RESTful</strong> (token API e documentazione), <strong>Token di incorporamento</strong></td></tr>
        <tr><td><strong>Rischio fornitori</strong></td><td><strong>Regole di Workflow</strong>, <strong>Generatore di modelli</strong>, <strong>Riferimento campi</strong>, <strong>Punteggio di rischio</strong>, <strong>Impostazioni predefinite FAIR</strong> (costi delle violazioni e limiti di perdita)</td></tr>
        <tr><td><strong>Monitoraggio e integrazioni</strong></td><td><strong>SRS</strong> (fonti di valutazione), <strong>Shadow SaaS</strong> (Grip, Hero, Zscaler), <strong>Integrazione IA</strong>, <strong>open-ctem</strong></td></tr>
        <tr><td><strong>Legale</strong></td><td><strong>Impostazioni CLM</strong></td></tr>
    </table>
    <p>* Solo super amministratori. Gli utenti Cyber TPRM che non sono amministratori possono aprire Regole di Workflow, Generatore di modelli e Riferimento campi.</p>
</div>

<div class="doc-section" id="admin-general">
    <h2>Portale Admin: Impostazioni Generali</h2>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Generale</span> contiene il nome dell'azienda, l'indirizzo della piattaforma, il timeout di sessione, il numero di accessi non riusciti prima del blocco di un account, il periodo di conservazione del registro attività, il fuso orario, le <a href="#language">lingue</a> e il <a href="#admin-branding">branding</a>. Fai clic su <span class="btn-label">Salva configurazione</span> per applicare. Il timeout di sessione (da 5 minuti a 24 ore), gli accessi non riusciti (da 1 a 50) e la durata del blocco (da 1 minuto a 24 ore) si applicano come salvati.</p><p>In <span class="menu-label">Utenti</span>, un account bloccato per accessi falliti mostra fino a quando lo è. Puoi sbloccarlo subito; anche una nuova password termina il blocco. Solo un super amministratore può sbloccare l'account di un amministratore.</p><p>In <span class="menu-label">Lockdown</span>, blocco degli scanner, limite di frequenza e indirizzi attendibili sono impostazioni separate, e la pagina mostra ciò che le regole attive del firewall applicano. I modelli email si possono salvare con il firewall attivo.</p><p>In <span class="menu-label">Scheduler</span>, l'attività <strong>Certificate Expiry Reminders</strong> è disattivata finché non la attivi. Sotto l'elenco scegli chi riceve l'email: tutti gli utenti Cyber TPRM attivi, un elenco di indirizzi o entrambi.</p><p>L'attività <strong>Public Registries</strong> dello Scheduler è disattivata finché non la attivi. Scarica una volta al giorno l'elenco pubblico del FedRAMP Marketplace; nessun dato dei fornitori viene inviato. La scheda <span class="menu-label">Documenti</span> del fornitore suggerisce poi le voci corrispondenti. Solo Cyber TPRM e gli amministratori le confermano o rifiutano. Una voce non cambia alcun punteggio e non è un certificato agli atti.</p>
</div>

<div class="doc-section" id="admin-branding">
    <h2>Branding &amp; Tema</h2>
    <p>Personalizza l'aspetto della piattaforma: carica i loghi dell'intestazione e del piè di pagina e la favicon, e imposta i colori dell'intestazione, del piè di pagina, dei pulsanti e della navigazione, nonché la sua larghezza. Scorri fino alla parte sul branding di <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Generale</span>. Ogni utente può comunque scegliere per sé il tema chiaro o scuro, vedi <a href="#dashboard-modules">Il tuo profilo</a>.</p>
</div>

<div class="doc-section" id="admin-super-admin">
    <h2>Livello Account Super-Admin</h2>
    <p>FairTPRM prevede due livelli di account amministratore: <strong>Super amministratori</strong> e <strong>Amministratori</strong>.</p>
    <table class="doc-table">
        <tr><th>Livello</th><th>Come riconoscerlo</th></tr>
        <tr><td><strong>Super amministratore</strong></td><td>L'account ha il contrassegno <span class="field-label">Super Admin</span>, mostrato in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti</span></td></tr>
        <tr><td><strong>Amministratore</strong></td><td>L'account è un amministratore o appartiene al gruppo integrato Administrator, senza il contrassegno Super Admin</td></tr>
    </table>
    <h3>Cosa può fare solo un super amministratore</h3>
    <ul>
        <li>Creare, modificare, disattivare o rimuovere account amministratore e aggiungere persone al gruppo Administrator</li>
        <li>Creare e modificare i gruppi ACL</li>
        <li>Aprire <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Backup del database</span> e <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML SSO</span></li>
        <li>Ottenere l'accesso eccezionale a un contratto riservato o eliminare un contratto da solo</li>
    </ul>
    <p>Questo impedisce a un amministratore ordinario di creare altri amministratori o di ampliare i propri diritti.</p>
    <div class="callout callout-warning">
        <strong>Ripristino dell'accesso:</strong> il primo account creato durante l'installazione è un super amministratore. Mantieni almeno due account di questo tipo. Se il single sign-on non funziona, l'<a href="#admin-saml">accesso locale di emergenza</a> ti consente di rientrare.
    </div>
</div>

<div class="doc-section" id="admin-users">
    <h2>Gestione Utenti</h2>
    <p>Gestisci gli account utente e le assegnazioni ai gruppi. Vai su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti</span>.</p>

    <h3>Assegnazione degli Utenti ai Gruppi ACL</h3>
    <ol class="steps">
        <li>Vai su <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti</span>.</li>
        <li>Trova l'utente nell'elenco.</li>
        <li>Fai clic sul pulsante <span class="btn-label">Gruppi</span> accanto al nome dell'utente.</li>
        <li>Apparirà una finestra modale che mostra tutti i gruppi disponibili con caselle di controllo. Seleziona i gruppi che vuoi assegnare (es. <strong>Cyber GRC</strong>, <strong>Administrator</strong>).</li>
        <li>Fai clic su <span class="btn-label">Salva assegnazioni</span>.</li>
    </ol>
    <p>Oltre ad assegnare i gruppi forniti, i super amministratori possono creare gruppi propri con un insieme di autorizzazioni personalizzato, vedi <a href="#admin-acl-groups">Gruppi ACL e controllo degli accessi personalizzato</a>.</p>

    <h3>Quando qualcuno lascia: Utenti cessati</h3>
    <p>La disattivazione di un account impedisce soltanto alla persona di accedere. La sua rimozione (qui, o dal tuo provider di identità tramite SCIM) pone fine definitivamente a ogni accesso, ma il nome resta su tutto ciò che la persona ha fatto. Ciò di cui era responsabile, come fornitori, attività e controlli, diventa non assegnato:</p>
    <ol class="steps">
        <li>Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Utenti cessati</span> e fai clic su <span class="btn-label">Apri</span> accanto alla persona.</li>
        <li>Seleziona alcuni o tutti i record, scegli una persona che può esserne titolare e fai clic su <span class="btn-label">Riassegna selezionati</span>. I record di cui nessuno ha bisogno possono essere chiusi con una nota.</li>
        <li>I compiti contrattuali passano invece all'ufficio Legale, vedi <a href="#legal-clm-account-changes">Compiti contrattuali quando cambia un account</a>.</li>
    </ol>
</div>

<div class="doc-section" id="admin-acl-groups">
    <h2>Gruppi ACL &amp; Controllo Accessi Personalizzato</h2>
    <p>La piattaforma include gruppi integrati: Administrator, Cyber TPRM, Procurement, Stakeholder, Auditor, Cyber GRC, GRC Contributors, Legal, Posture Management (usato con Grip) e Authorized Signers (usato con il CLM). I <strong>super amministratori</strong> possono anche creare gruppi propri e definire esattamente cosa può fare ciascuno. Apri <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Gruppi ACL</span>. Qualsiasi amministratore può visualizzare questa pagina; solo i super amministratori vedono i comandi per creare, modificare e gestire le autorizzazioni.</p>

    <h3>I gruppi predefiniti sono protetti</h3>
    <p>I gruppi integrati sono contrassegnati come <strong>Sistema</strong>. Non possono essere eliminati né rinominati e le loro autorizzazioni sono di sola lettura: puoi aprire <span class="btn-label">Visualizza autorizzazioni</span> per vedere esattamente cosa concedono, ma non modificarle. In questo modo le impostazioni predefinite su cui tutti fanno affidamento restano stabili.</p>

    <h3>Creare un gruppo personalizzato</h3>
    <ol class="steps">
        <li>Fai clic su <span class="btn-label">+ Crea Gruppo</span>.</li>
        <li>Inserisci un <span class="field-label">Nome Gruppo (macchina)</span> (lettere minuscole, numeri, trattini bassi &mdash; è fisso una volta creato), un <span class="field-label">Nome Visualizzato</span> descrittivo e una <span class="field-label">Descrizione</span>.</li>
        <li>Facoltativamente, usa <span class="field-label">Copia autorizzazioni da</span> per <strong>clonare</strong> un gruppo esistente (anche un gruppo di Sistema) come punto di partenza, poi perfezionalo. Lascia <em>Nessuna autorizzazione iniziale</em> per costruirlo da zero.</li>
        <li>Fai clic su <span class="btn-label">Crea Gruppo</span>.</li>
    </ol>

    <h3>Regolare la matrice dei permessi</h3>
    <p>Apri i <span class="btn-label">Permessi</span> di un gruppo personalizzato. I permessi sono raggruppati per modulo (Onboarding Fornitore, Analisi FAIR, Valutazioni, Security Rating (SRS), Revisioni Annuali, GRC, Gestione della postura (Grip) e Api). Ogni permesso è contrassegnato come <strong>Lettura</strong> o <strong>Lettura/Scrittura</strong>, e ogni modulo ha tre preimpostazioni con un clic:</p>
    <ul>
        <li><span class="btn-label">Lettura</span> &mdash; concede solo i permessi di visualizzazione/elenco/esportazione per quel modulo.</li>
        <li><span class="btn-label">Lettura &amp; Scrittura</span> &mdash; concede tutto (visualizzazione <em>e</em> modifica).</li>
        <li><span class="btn-label">Nessuno</span> &mdash; cancella il modulo.</li>
    </ul>
    <p>Fai clic su <span class="btn-label">Salva Permessi</span> al termine. Concedere <strong>Lettura</strong> non implica mai l'accesso in scrittura &mdash; la capacità di modificare qualcosa è sempre una concessione separata ed esplicita. Tutte le modifiche ai gruppi vengono registrate nel log di audit.</p>
</div>

<div class="doc-section" id="admin-templates">
    <h2>Generatore di Template di Valutazione</h2>
    <p>Il <strong>Generatore di modelli</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Generatore di modelli</span>) è il luogo in cui gli amministratori e gli utenti Cyber TPRM progettano i questionari di valutazione e di onboarding. Usa <span class="btn-label">+ Aggiungi sezione</span> e <span class="btn-label">+ Aggiungi domanda</span> per costruire un modello.</p>

    <h3>Chi può inviare un modello e regole sulle lacune</h3>
    <p><span class="field-label">Chi può inviare questa valutazione</span> limita un modello ai gruppi scelti; gli amministratori e Cyber TPRM possono sempre inviarlo. Il questionario CCPA usa questa funzione per consentire all'ufficio Legale di inviarlo a qualsiasi fornitore. Una domanda può anche avere una regola sulle lacune: quando la risposta non è quella conforme, i revisori la vedono come lacuna con una gravità e delle indicazioni. Chi risponde non vede mai le regole sulle lacune.</p>

    <h3>Tipi di domanda e mappatura dei campi</h3>
    <p>Il <span class="field-label">Tipo di Domanda</span> di una domanda ora include <strong>Telefono</strong>, <strong>Numero VAT</strong>, <strong>Caselle di controllo</strong> e <strong>Gruppo di Pulsanti (Multi)</strong> oltre ai familiari tipi testo, menu a discesa e radio (vedi <a href="#custom-onboarding">Campi di Onboarding Personalizzati</a> per cosa acquisisce ciascuno). Il <span class="field-label">Nome Campo</span> di una domanda mappa la sua risposta a un campo fornitore; scegli un campo integrato o uno personalizzato che hai registrato in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Riferimento Campi</span>.</p>

    <h3>Istruzioni per il Caricamento del Certificato</h3>
    <p>In un template puoi compilare le <span class="field-label">Istruzioni per il Caricamento del Certificato</span> &mdash; il testo mostrato a un fornitore nel messaggio <em>&ldquo;Hai un Certificato?&rdquo;</em>. Questo consente a un template di invitare qualsiasi certificato (SOC 2 Type 2, ISO 27001 e così via), non solo ISO 27001. Se lo lasci vuoto, viene mostrato un messaggio generico.</p>

    <h3>Visibilità basata sui ruoli nei template di onboarding</h3>
    <p>Per i template di <strong>onboarding</strong>, le sezioni e le domande personalizzate portano i controlli <span class="field-label">Visibile ai Ruoli</span> e <span class="field-label">Ruoli con Visibilità e Modifica</span>, così decidi chi può vedere e modificare ogni campo personalizzato. Vedi <a href="#custom-onboarding">Campi di Onboarding Personalizzati &amp; la Scheda Dati Personalizzati</a>.</p>

    <h3>I template disattivati sono nascosti per impostazione predefinita</h3>
    <p>L'elenco dei template mostra solo i template <strong>attivi</strong>. Se alcuni sono stati disattivati, un pulsante <span class="btn-label">Mostra Disattivati (N)</span> li rivela (e commuta su <span class="btn-label">Nascondi Disattivati (N)</span>), mantenendo l'elenco di un tenant di lunga durata focalizzato sui template effettivamente in uso senza perdere l'accesso a quelli ritirati.</p>
</div>

<div class="doc-section" id="admin-risk-scoring">
    <h2>Configurazione Punteggio Rischio &amp; Maturità</h2>
    <p>Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Punteggio di rischio</span> per personalizzare come i rischi vengono visualizzati e valutati nel Registro dei Rischi, nella relativa mappa di calore e in tutti i moduli sui rischi. Le modifiche hanno effetto immediato; non è necessario alcun riavvio.</p>

    <h3>Fasce di rischio</h3>
    <p>La piattaforma utilizza quattro fasce di rischio: <strong>Critico</strong>, <strong>Alto</strong>, <strong>Medio</strong> e <strong>Basso</strong>. Per ogni fascia puoi modificare tre cose:</p>
    <ul>
        <li><strong>Etichetta di visualizzazione</strong> -- Il nome mostrato nei badge, nei report e nel registro rischi (es., cambia "Critico" in "Molto Alto" per corrispondere al tuo ISMS).</li>
        <li><strong>Soglia punteggio</strong> -- Il punteggio minimo (1&ndash;25) che un rischio deve raggiungere per rientrare in questa fascia. Le soglie devono rimanere in ordine: Critico &gt; Alto &gt; Medio. La piattaforma lo applica automaticamente.</li>
        <li><strong>Colore</strong> -- Usa il selettore colore o digita direttamente un codice esadecimale. Un badge di anteprima live si aggiorna mentre digiti così puoi vedere il risultato prima di salvare.</li>
    </ul>
    <p>Fai clic su <span class="btn-label">Salva impostazioni</span> per applicare. Fai clic su <span class="btn-label">Ripristina i valori predefiniti</span> per ripristinare tutti i valori originali.</p>

    <div class="callout callout-info">
        <strong>Soglie predefinite:</strong> Critico &ge;20, Alto &ge;12, Medio &ge;6, Basso &lt;6. La formula del punteggio sottostante (Probabilità &times; Impatto, 1&ndash;25) non cambia.
    </div>

    <h3>Nomi dei livelli di probabilità e conseguenza</h3>
    <p>Il registro rischi usa una matrice 5&times;5. Puoi rinominare tutti i cinque livelli di probabilità (predefinito: Raro / Improbabile / Possibile / Probabile / Quasi Certo) e tutti i cinque livelli di conseguenza (predefinito: Insignificante / Minore / Moderato / Maggiore / Catastrofico) per corrispondere alla terminologia approvata dalla tua organizzazione. Queste sono solo etichette di visualizzazione -- i valori numerici sottostanti e la formula di punteggio sono invariati.</p>

    <h3>Nomi delle categorie di rischio</h3>
    <p>Le sette etichette delle categorie di rischio (Strategico, Operativo, Finanziario, Conformità, Reputazionale, Tecnologia, Terze Parti) possono anche essere rinominate per corrispondere al linguaggio interno della tua organizzazione.</p>

    <h3>Modelli di maturità configurabili (SSE-CMM / CMMI)</h3>
    <p>Scorri la pagina Punteggio di rischio fino alla sezione <strong>Modello di maturità</strong>. Per impostazione predefinita la piattaforma usa una scala di maturità integrata a 4 livelli (Iniziale / In sviluppo / Definito / Gestito). Questa funzionalità consente di passare a una scala a 5 livelli o di rinominare i livelli per allinearli a CMMI o SSE-CMM, senza modificare nient'altro.</p>

    <h4>Abilitare il modello personalizzato</h4>
    <ol class="steps">
        <li>Spunta <span class="field-label">Abilita modello di maturità personalizzato</span>. I campi di configurazione appaiono sotto l'interruttore.</li>
        <li>Sotto <span class="field-label">Numero di Livelli di Maturità</span>, scegli <strong>4 livelli</strong> (predefinito) o <strong>5 livelli</strong> (CMMI / SSE-CMM).</li>
        <li>Digita la tua etichetta in ogni campo di livello. Puoi anche fare clic su uno dei pulsanti preimpostati:
            <ul>
                <li><span class="btn-label">Applica SSE-CMM (5 livelli)</span> -- compila Eseguito Informalmente / Pianificato e Monitorato / Ben Definito / Controllato Quantitativamente / Miglioramento Continuo.</li>
                <li><span class="btn-label">Ripristina Predefinito (4 livelli)</span> -- compila le etichette originali Iniziale / In Sviluppo / Definito / Gestito.</li>
            </ul>
        </li>
        <li>Fai clic su <span class="btn-label">Salva Impostazioni Maturità</span>.</li>
    </ol>

    <h4>Dove appare la scala configurata</h4>
    <p>Una volta salvata, la scala configurata si riflette ovunque venga mostrata la maturità:</p>
    <ul>
        <li><strong>Questionario di Valutazione</strong> -- il selettore di maturità mostra i nomi delle tue etichette sui pulsanti e nei tooltip.</li>
        <li><strong>Dashboard Punteggio di Maturità CSF</strong> -- il punteggio complessivo e i punteggi di dominio vengono riportati rispetto al tuo massimo configurato (4,0 o 5,0).</li>
        <li><strong>Pagina Framework</strong> -- la maturità media per framework mostra "X,XX / 4,00" o "X,XX / 5,00".</li>
        <li><strong>Report PDF valutazione</strong> -- le caselle dei livelli, le etichette dei livelli e le larghezze delle barre usano tutti i tuoi livelli e etichette configurati.</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Disattivare la funzionalità</strong> ripristina il comportamento predefinito a 4 livelli ovunque. I dati di valutazione storici già memorizzati (valutazioni di maturità 1&ndash;4) non vengono modificati -- le risposte esistenti si mappano semplicemente di nuovo alle etichette predefinite.
    </div>
</div>

<div class="doc-section" id="workflow-rules">
    <h2>Regole Workflow</h2>
    <p>Le regole del flusso di lavoro creano automaticamente valutazioni di follow-up. Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Regole di Workflow</span>. Possono gestirle gli amministratori e gli utenti Cyber TPRM.</p>

    <h3>Come funzionano le regole</h3>
    <p>Ogni regola è composta da tre parti:</p>
    <ul>
        <li><strong>Trigger:</strong> l'onboarding di un fornitore viene approvato, oppure viene completato un modello di valutazione scelto.</li>
        <li><strong>Condizione:</strong> sempre, oppure solo quando una domanda è uguale a un valore. Per esempio: il fornitore ha risposto che il suo prodotto usa l'IA.</li>
        <li><strong>Azione:</strong> una o più valutazioni vengono create e inviate via email al <span class="field-label">Contatto Fornitore</span>, allo <span class="field-label">Stakeholder</span> o al <span class="field-label">Creatore dell'Assessment</span>.</li>
    </ul>

    <h3>Catene</h3>
    <p>Quando viene completata una valutazione creata da una regola, vengono eseguite a loro volta le regole di quel modello, così puoi costruire una catena. Una protezione contro i cicli ferma le regole che si attiverebbero a vicenda all'infinito.</p>

    <h3>Creazione di una regola</h3>
    <ol class="steps">
        <li>Fai clic su <span class="btn-label">+ Crea Regola</span> e inserisci un <span class="field-label">Nome Regola</span>.</li>
        <li>Scegli il trigger.</li>
        <li>Scegli la condizione: sempre, oppure una domanda e il valore a cui deve essere uguale.</li>
        <li>Seleziona le valutazioni da creare e scegli chi le riceve.</li>
        <li>Fai clic su <span class="btn-label">Crea Regola</span>. In seguito puoi disabilitare, modificare o eliminare una regola.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Ogni approvazione conta.</strong> Le regole vengono eseguite sia che un fornitore venga approvato nella sua pagina, sia in blocco nell'elenco dei fornitori.
    </div>
</div>

<div class="doc-section" id="admin-ai-costs">
    <h2>Utilizzo e Limiti di Costo IA</h2>
    <p>Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integrazione IA</span> per gestire le impostazioni della piattaforma di IA e monitorare la spesa.</p>
    <h3>Utilizzo e tariffe</h3>
    <p>Il riquadro <strong>Utilizzo, costo e limite mensile dell'IA</strong> mostra l'utilizzo dell'IA di questo mese per funzionalità e il relativo costo, con una proiezione fino alla fine del mese. Per ogni piattaforma puoi inserire le tariffe del tuo fornitore: dollari statunitensi per <strong>1 milione</strong> di token in input e in output, e per 1.000 ricerche web. La <span class="field-label">Stima dei costi</span> calcola il prezzo dell'utilizzo di questo mese su ogni piattaforma, così puoi confrontarle prima di cambiare.</p>
    <h3>Limite mensile</h3>
    <p>Imposta il <span class="field-label">Limite mensile di IA</span> in dollari statunitensi o in token, oppure lascialo senza limite. Quando l'utilizzo lo raggiunge, ogni funzionalità di IA si ferma fino al primo giorno del mese successivo. <span class="field-label">Avvisa al (% del limite)</span> mostra un avviso in anticipo, e a quel punto puoi sospendere i processi in background, come la revisione della privacy dei fornitori, per riservare il resto alle persone. Fai clic su <span class="btn-label">Salva tariffe e limite</span>.</p>
    <div class="callout callout-info">
        <strong>Nota sulla privacy:</strong> le risposte alle valutazioni, i dati dei fornitori e, quando è attiva la revisione dei contratti con IA, il testo dei contratti vengono inviati alla piattaforma di IA che configuri. Verifica il tuo accordo con tale fornitore.
    </div>
</div>

<div class="doc-section" id="admin-email">
    <h2>Configurazione Email</h2>
    <p>Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni email</span>. Le email vengono inviate tramite <strong>Microsoft 365 (Graph API)</strong> o un server <strong>SMTP</strong> (host, porta, nome utente, password, crittografia e indirizzo del mittente). Fai clic su <span class="btn-label">Salva impostazioni email</span>, poi invia un'email di prova. Le altre schede contengono i testi delle email e le impostazioni per gli aggiornamenti sull'approvvigionamento, gli avvisi di violazione e Shadow SaaS.</p>
</div>

<div class="doc-section" id="admin-saml">
    <h2>SAML / SSO</h2>
    <p><strong>Solo un super amministratore può aprire questa pagina.</strong></p>
    <p>Configura il Single Sign-On con SAML 2.0. Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML SSO</span>. Consente agli utenti di accedere con il provider di identità della tua organizzazione (Okta, Microsoft Entra ID, ecc.).</p>
    <ol class="steps">
        <li>Seleziona <span class="field-label">Abilita SAML 2.0</span>.</li>
        <li>Compila tutti i campi obbligatori dell'Identity Provider (<span class="field-label">Entity ID dell'IdP</span>, <span class="field-label">URL Single Sign-On dell'IdP</span>, <span class="field-label">Certificato X.509 dell'IdP</span>) e del Service Provider (<span class="field-label">Entity ID dell'SP</span>, <span class="field-label">URL Assertion Consumer Service dell'SP</span>). L'SSO si attiva solo quando <strong>tutti</strong> questi campi sono compilati; un modulo compilato parzialmente resta disabilitato.</li>
        <li>Fai clic su <span class="btn-label">Salva configurazione SAML</span>.</li>
    </ol>

    <h3>Utilizzo contemporaneo del login locale e SSO</h3>
    <p>Per impostazione predefinita, abilitare SSO <strong>non</strong> disattiva il modulo locale di nome utente/password &mdash; la pagina di accesso mostra un pulsante <strong>Accedi con SSO</strong> <em>e</em> un'opzione di accesso locale, così entrambi funzionano fianco a fianco. Il comportamento è controllato da un singolo interruttore di login locale:</p>
    <table>
        <tr><th>Modalità</th><th>Cosa vedono gli utenti</th></tr>
        <tr><td><strong>Login locale abilitato</strong> (predefinito)</td><td>Pulsante SSO <em>e</em> il modulo nome utente/password. Usalo per eseguire entrambi contemporaneamente.</td></tr>
        <tr><td><strong>Login locale disabilitato</strong> (solo SSO)</td><td>SSO è l'unico percorso per gli utenti normali. L'account <strong>break-glass admin</strong> designato può ancora accedere localmente, così un provider di identità non funzionante non può mai bloccare tutti.</td></tr>
    </table>
    <p>Se SAML non è effettivamente configurato, l'interruttore viene ignorato e il login locale rimane sempre disponibile (rete di sicurezza anti-blocco).</p>

    <h3>Break-glass: consentire SAML e login locale insieme (file di configurazione)</h3>
    <p>L'interruttore di login locale può essere impostato in due modi. L'impostazione del file di configurazione, quando presente, <strong>ha la precedenza sul valore del database</strong> &mdash; un controllo break-glass che non necessita di accesso al database, così puoi sempre ripristinare il login locale anche se SSO non funziona correttamente.</p>
    <table>
        <tr><th>Dove</th><th>Come</th></tr>
        <tr><td>Pagina Admin &rarr; SAML SSO</td><td>Nel riquadro <strong>Impostazioni di connessione</strong>, seleziona o deseleziona <span class="field-label">Consenti login locale con nome utente/password (oltre a SSO)</span> e fai clic su <span class="btn-label">Salva configurazione SAML</span>. Questo scrive l'impostazione <code>local_login_enabled</code> (abilitata per impostazione predefinita); non è necessario alcun SQL.</td></tr>
        <tr><td>File di configurazione (ha la precedenza se impostato)</td><td>In <code>config/config.php</code>, sotto il blocco <code>auth</code>, imposta <code>'local_login_enabled' =&gt; true</code> per mantenere il login locale sempre disponibile (sia locale + SSO), o <code>false</code> per solo SSO. Questo <strong>sostituisce</strong> l'interruttore sopra; mentre è impostato, la casella di controllo nella pagina SAML viene mostrata in sola lettura. Rimuovi la riga per gestirla nuovamente dall'interfaccia utente. Riavvia il container dopo aver modificato <code>config.php</code>.</td></tr>
    </table>
    <p>Per eseguire <strong>sia SAML che il login locale</strong> senza modifiche al database, configura SAML come sopra e aggiungi questo al blocco <code>auth</code> di <code>config/config.php</code>, poi riavvia il container:</p>
    <pre><code>'auth' =&gt; [
    // ...
    // Break-glass: true = login locale sempre disponibile insieme a SSO;
    // false = solo SSO (l'admin break-glass può ancora accedere localmente).
    'local_login_enabled' =&gt; true,
],</code></pre>
</div>

<div class="doc-section" id="admin-ai">
    <h2>Integrazione AI</h2>
    <p>Abilita le funzionalità basate sull'IA, tra cui il perfezionamento delle note di valutazione, i suggerimenti sui controlli, i commenti sui fornitori, le spiegazioni in parole semplici dei risultati FAIR (l'IA non imposta né modifica mai una cifra), la revisione dei contratti, la revisione della privacy dei fornitori e l'assistenza linguistica per i report. Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integrazione IA</span> per scegliere un provider e inserirne la chiave API. È attiva una sola piattaforma alla volta. Il modello FAIR / Structured Output si applica solo a OpenWebUI.</p>
    <p>Piattaforme AI supportate:</p>
    <ul>
        <li><strong>Anthropic (Claude)</strong> &mdash; si connette direttamente all'API nativa di Claude (es. <code>claude-opus-4-8</code>). Incolla la tua chiave API Anthropic; l'endpoint viene impostato di default sull'URL Messages standard. Supporta la <strong>ricerca web</strong> live, così gli Avvisi di Violazione e le scansioni OSINT sono basati su fonti correnti e citate.</li>
        <li><strong>OpenAI (ChatGPT)</strong> &mdash; si connette direttamente a OpenAI (es. <code>gpt-4o</code>). Incolla la tua chiave API OpenAI. Per le scansioni Violazione &amp; OSINT usa un modello con capacità di ricerca web (predefinito <code>gpt-4o-search-preview</code>) così quelle scansioni sono basate su fonti live.</li>
        <li><strong>OpenWebUI</strong> &mdash; token bearer JWT contro un endpoint compatibile con OpenAI.</li>
        <li><strong>LibreChat</strong> &mdash; autenticazione tramite chiave API, basata su agenti; l'agente gestisce il proprio modello e il campionamento.</li>
        <li><strong>Personalizzato</strong> &mdash; incolla un template di intestazioni + corpo in stile curl per qualsiasi altro endpoint compatibile con OpenAI (o orchestratore).</li>
    </ul>
    <p><strong>Scelta e caricamento di un modello:</strong> dopo aver inserito e <strong>salvato</strong> una chiave, fai clic su <span class="btn-label">Load models</span> per recuperare l'elenco dei modelli. Il pulsante si trova nelle schede OpenWebUI e OpenAI e accanto al campo del modello FAIR condiviso, che si applica solo a OpenWebUI. Per Anthropic, digita il nome del modello direttamente (es. <code>claude-opus-4-8</code>).</p>
    <p><strong>Ancoraggio degli Avvisi di Violazione:</strong> gli scanner Violazione &amp; OSINT hanno bisogno di un provider in grado di cercare sul web. <strong>Anthropic (Claude)</strong> e <strong>OpenAI (ChatGPT)</strong> si ancorano nativamente; OpenWebUI / LibreChat si ancorano solo se l'agente sottostante ha la navigazione; la piattaforma Personalizzata si ancora solo quando è configurato un URL di Ricerca Web.</p>
    <p>Il provider AI attivo alimenta anche la <strong>traduzione automatica delle domande di valutazione</strong> (vedi <a href="#language">Cambiare la Lingua</a>).</p>
</div>

<!-- ================================================================
     LARGE DATABASE BACKUPS
     ================================================================ -->
<div class="doc-section" id="admin-backup">
    <h2>Backup &amp; Ripristini di Database di Grandi Dimensioni</h2>
    <p><strong>Solo un super amministratore può aprire questa pagina.</strong></p>
    <p>Il backup e il ripristino (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Backup del database</span>) gestiscono <strong>database di diversi gigabyte</strong> e singoli record che si avvicinano a <strong>1&nbsp;GB</strong>. Crea un backup e scaricalo prima di ogni aggiornamento, e conservane una copia fuori dal server. Il ripristino sostituisce tutti i dati attuali; per confermare digita <code>RESTORE</code>.</p>
    <div class="callout callout-info">
        <strong>Per database molto grandi:</strong> Un backup o un ripristino di un file di diversi gigabyte può richiedere del tempo &mdash; lascia la pagina aperta fino al completamento. I dataset estremamente grandi (decine di gigabyte) è meglio ripristinarli dalla riga di comando del server.
    </div>
</div>

<div class="doc-section" id="admin-updates">
    <h2>Aggiornamento della Piattaforma</h2>
    <p>Gli amministratori possono controllare la presenza di nuove versioni nella piattaforma. Vai in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Versione</span>.</p>
    <ol class="steps">
        <li>Il riquadro <strong>Stato attuale</strong> mostra la <span class="field-label">Versione installata</span> e se ne è disponibile una più recente.</li>
        <li>La pagina controlla il registro ogni volta che la apri. Se il tuo registro richiede un accesso, apri <strong>Registry credentials</strong> nella scheda <span class="field-label">Server di aggiornamento</span>. L'indirizzo del registro è fisso.</li>
        <li>Apri i passaggi di aggiornamento consigliati nella pagina e seguili sull'host: esegui il backup, scarica la nuova immagine e sostituisci il container.</li>
    </ol>
    <p><strong>Aggiornamento sull'host o pulsante Aggiorna?</strong> L'aggiornamento sull'host sostituisce l'intero container, compresi il sistema operativo e le relative correzioni di sicurezza. Il pulsante Aggiorna sostituisce solo i file dell'applicazione.</p>
    <div class="callout callout-danger">
        <strong>Passaggio alla 3.1.0 dalla 3.0.1 o versioni precedenti:</strong> usa l'aggiornamento sull'host. Il primo avvio aggiorna la cartella del database a MariaDB 11.8. L'operazione non può essere annullata e un'immagine precedente non può più aprire quella cartella. Crea prima un backup in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Backup del database</span> e scaricalo. Non eseguire mai <code>docker compose down -v</code>: elimina il database.
    </div>
</div>


<!-- ================================================================
     FAQ (SEARCHABLE)
     ================================================================ -->
<div class="doc-section" id="faq">
    <h2>Domande Frequenti</h2>
    <p>Digita una parola chiave di seguito per filtrare immediatamente le domande &mdash; ad esempio <em>lingua</em>, <em>VID</em>, <em>onboarding</em>, <em>Grip</em> o <em>password</em>.</p>
    <div class="faq-search-wrap">
        <input type="text" id="faqSearch" class="faq-search" placeholder="Cerca nelle FAQ&hellip;" aria-label="Search frequently asked questions" autocomplete="off">
    </div>
    <p class="faq-count" id="faqCount"></p>
    <div id="faqList">

        <details class="faq-item"><summary>Gli utenti possono accedere contemporaneamente con SSO e una password locale?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Sì. L'abilitazione di SAML/SSO <strong>non</strong> disattiva il login locale per impostazione predefinita: la pagina di accesso mostra insieme un pulsante <strong>Accedi con SSO</strong> e un'opzione con nome utente/password locali. Questo comportamento si controlla con la casella <strong>Consenti login locale con nome utente/password</strong> nella pagina <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML SSO</span> (lasciala selezionata per avere entrambi; deselezionala per il solo SSO, nel qual caso l'amministratore di emergenza può comunque accedere localmente). Per un controllo di emergenza che non richiede il database, la stessa impostazione può essere forzata in <code>config/config.php</code> tramite <code>'local_login_enabled' =&gt; true</code>, che ha la precedenza sulla casella. Vedi <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>L'SSO è mal configurato e nessuno riesce ad accedere. Come rientro?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Usa il controllo break-glass: in <code>config/config.php</code>, sotto il blocco <code>auth</code>, imposta <code>'local_login_enabled' =&gt; true</code> e riavvia il container. Questo riabilita il modulo locale di nome utente/password indipendentemente dall'impostazione del database, così puoi accedere e correggere la configurazione SAML. Vedi <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>Come cambio la lingua della piattaforma?<span class="faq-tag">Lingua</span></summary>
            <div class="faq-body"><p>Fai clic su <strong>Profilo</strong> (in alto a destra), apri la scheda <strong>Preferenza Lingua</strong>, scegli la tua lingua e fai clic su <strong>Aggiorna Lingua</strong>. Questo cambia solo il tuo schermo. Vedi <a href="#language">Cambiare la Lingua</a>.</p></div></details>

        <details class="faq-item"><summary>Quali lingue sono supportate?<span class="faq-tag">Lingua</span></summary>
            <div class="faq-body"><p>Inglese, Spagnolo, Italiano, Ucraino, Cinese (Semplificato), Hindi, Francese e Portoghese. Il tuo amministratore decide quali di queste appaiono nel tuo elenco; l'inglese è sempre disponibile.</p></div></details>

        <details class="faq-item"><summary>Ho cambiato la lingua ma alcuni testi sono ancora in inglese. Perché?<span class="faq-tag">Lingua</span></summary>
            <div class="faq-body"><p>Alcune cose diverse possono rimanere in inglese anche dopo aver cambiato lingua:</p>
            <ul>
                <li><strong>Testo dell'interfaccia non ancora tradotto.</strong> Menu, pulsanti ed etichette sono tradotti ovunque esista una traduzione per la tua lingua. Se una particolare stringa non è ancora stata tradotta nella tua lingua, ricade sull'inglese invece di mostrare uno spazio vuoto &mdash; quindi potresti vedere qualche etichetta occasionale in inglese.</li>
                <li><strong>Qualsiasi cosa sia stata digitata.</strong> I contenuti che tu o i tuoi fornitori immettete &mdash; nomi dei fornitori, note, nomi dei documenti caricati, risposte a testo libero &mdash; vengono mostrati esattamente come sono stati scritti, in qualunque lingua fosse.</li>
                <li><strong>Domande di valutazione senza un provider AI.</strong> Il testo delle <em>domande</em> delle valutazioni dei fornitori viene tradotto automaticamente solo quando il tuo amministratore ha configurato un provider AI; senza di esso, le domande rimangono nella lingua in cui sono state scritte. I valori delle risposte memorizzate rimangono sempre in inglese in modo che il punteggio rimanga coerente.</li>
                <li><strong>Le email e alcuni componenti di terze parti</strong> non sono controllati dalla tua impostazione della lingua.</li>
            </ul>
            <p>Se vedi un'etichetta dell'interfaccia che dovrebbe essere tradotta ma non lo è, comunicalo al tuo amministratore in modo che il testo mancante possa essere aggiunto.</p></div></details>

        <details class="faq-item"><summary>Perché non riesco a inviare il mio fornitore per la revisione?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>Un fornitore può essere inviato solo dopo aver completato l'<strong>Onboarding Procurement</strong> (impostato su <strong>Sì</strong>) e aver un <strong>ID Fornitore (VID)</strong> valido di 4&ndash;8 cifre. Apri il fornitore, compila entrambi nella scheda <strong>Informazioni Fornitore</strong>, salva, poi fai clic su <strong>Invia per Revisione</strong>. Vedi <a href="#onboarding-workflow">Onboarding Fornitore</a> e <a href="#troubleshooting">Risoluzione dei Problemi</a>.</p></div></details>

        <details class="faq-item"><summary>Cos'è un ID Fornitore (VID) e dove lo ottengo?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>Il VID è un numero di 4&ndash;8 cifre assegnato al fornitore dal tuo sistema di procurement quando il fornitore viene inserito. Collega il fornitore qui ai tuoi record di procurement e finanziari. Se non ne hai uno, il fornitore non ha ancora completato l'onboarding procurement.</p></div></details>

        <details class="faq-item"><summary>Il campo nel mio fornitore dice "VSU Onboarded", ma la guida dice "Onboarding dell'approvvigionamento". Qual è quello giusto?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>Sono lo stesso campo. È stato rinominato con il nome più chiaro <strong>"Onboarding dell'approvvigionamento"</strong>. Un modello creato in una versione precedente può ancora mostrare il vecchio nome; un amministratore può modificare il testo della domanda nel Generatore di modelli.</p></div></details>

        <details class="faq-item"><summary>Non vedo la sezione Legale nella barra laterale. Perché?<span class="faq-tag">Legale</span></summary>
            <div class="faq-body"><p>Compare solo quando un amministratore ha attivato il modulo CCPA o CLM in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span>, e solo per le persone il cui gruppo può usarlo. Vedi <a href="#legal-overview">La sezione Legale</a>.</p></div></details>

        <details class="faq-item"><summary>Chi può vedere e modificare i contratti?<span class="faq-tag">Legale</span></summary>
            <div class="faq-body"><p>Per impostazione predefinita l'ufficio Legale e gli amministratori gestiscono i contratti, Cyber TPRM legge e commenta, e l'ufficio Approvvigionamento lavora su acquisizione e redazione e legge il resto. L'ufficio Legale può scegliere una politica più restrittiva o limitare l'accesso a un singolo contratto. Vedi <a href="#legal-clm-access">Politica di accesso ai contratti</a>.</p></div></details>

        <details class="faq-item"><summary>Qual è la differenza tra i contratti dell'approvvigionamento e i contratti legali (CLM)?<span class="faq-tag">Legale</span></summary>
            <div class="faq-body"><p><span class="menu-label">Legale</span> &rarr; <span class="menu-label">Contratti (CLM)</span> è dove un contratto viene redatto, negoziato, firmato e rinnovato. <span class="menu-label">Approvvigionamento</span> &rarr; <span class="menu-label">Contratti</span> elenca i documenti contrattuali archiviati con i fornitori. Un contratto firmato in CLM vi viene archiviato automaticamente, con la stessa data di scadenza.</p></div></details>

        <details class="faq-item"><summary>Come faccio a sapere se un fornitore rientra nel CCPA?<span class="faq-tag">Legale</span></summary>
            <div class="faq-body"><p>Controlla il riquadro <strong>Privacy California (CCPA)</strong> nella pagina del fornitore, oppure apri <span class="menu-label">Legale</span> &rarr; <span class="menu-label">Fornitori CCPA</span>. Lo stato deriva dalle risposte di onboarding o è stato impostato manualmente. Vedi <a href="#legal-ccpa">Fornitori CCPA</a>.</p></div></details>

        <details class="faq-item"><summary>Dove firmo un contratto?<span class="faq-tag">Legale</span></summary>
            <div class="faq-body"><p>Se sei un firmatario autorizzato, apri <span class="menu-label">Firme in sospeso</span> in cima alla barra laterale. Tutti gli altri firmano tramite il link ricevuto via email. Vedi <a href="#legal-clm-signing-authorities">Firmatari autorizzati</a> e <a href="#legal-contract-signature">Firma elettronica</a>.</p></div></details>

        <details class="faq-item"><summary>Cosa significa "Revisione AI" per un fornitore?<span class="faq-tag">Revisione AI</span></summary>
            <div class="faq-body"><p>È uno stato di revisione separato per i fornitori i cui servizi usano AI, così possono essere tracciati separatamente dalle revisioni ordinarie. Un utente Cyber TPRM o admin sposta un fornitore in esso con il link <strong>Forza Revisione AI</strong>. Vedi <a href="#ai-review">Revisione AI per i Fornitori</a>.</p></div></details>

        <details class="faq-item"><summary>Non vedo il link "Forza Revisione AI". Perché?<span class="faq-tag">Revisione AI</span></summary>
            <div class="faq-body"><p>Appare solo quando hai il permesso di approvazione, il campo <strong>I Servizi Utilizzano AI</strong> del fornitore è <strong>Sì</strong>, e il fornitore non è già in Revisione AI.</p></div></details>

        <details class="faq-item"><summary>Cos'è la pagina Stato Cyber Procurement?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>Una pagina in linguaggio semplice (<strong>TPRM &rarr; Procurement &rarr; Stato Cyber</strong>) dove il procurement può vedere quali fornitori il team cyber sta esaminando e leggere gli aggiornamenti datati che il team cyber pubblica. Vedi <a href="#procurement-cyber-status">Stato Cyber Procurement</a>.</p></div></details>

        <details class="faq-item"><summary>Come riceve il procurement le email di aggiornamento?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>Un amministratore attiva il <strong>Digest Aggiornamento Procurement</strong> in <strong>Admin &rarr; Impostazioni Email</strong> e aggiunge gli indirizzi dei destinatari. Viene inviato via email settimanalmente (per impostazione predefinita il lunedì alle 7:00) e può anche essere inviato su richiesta.</p></div></details>

        <details class="faq-item"><summary>Cos'è Grip e cosa fa qui?<span class="faq-tag">Integrazioni</span></summary>
            <div class="faq-body"><p>Grip Security scopre le app SaaS usate nella tua organizzazione. Quando connesso (<strong>Admin &rarr; Shadow SaaS</strong>), la piattaforma importa automaticamente quelle app, i conteggi degli utenti, i punteggi di rischio e gli avvisi nel tuo elenco Shadow SaaS. Vedi <a href="#shadow-saas-grip">Integrazione Grip Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>Qual è la differenza tra le integrazioni Grip e Hero?<span class="faq-tag">Integrazioni</span></summary>
            <div class="faq-body"><p>Entrambe alimentano lo stesso elenco Shadow SaaS da un servizio di scoperta di terze parti &mdash; Grip Security o HERO Security &mdash; e condividono entrambi il blocco Zscaler e il job di Reidratazione Programmata. Si <strong>escludono a vicenda</strong>: abilitarne uno disabilita l'altro, così esegui qualunque provider utilizzi la tua organizzazione. Vedi <a href="#shadow-saas-hero">Integrazione Hero Shadow SaaS</a>.</p></div></details>

        <details class="faq-item"><summary>Il "Test Connessione" di Grip è fallito. Cosa devo controllare?<span class="faq-tag">Integrazioni</span></summary>
            <div class="faq-body"><p>Conferma che il <strong>Server (URL Base Tenant)</strong> termini con <code>/public/saas</code>, che il <strong>Token API</strong> sia aggiornato e che il tuo server possa raggiungere l'endpoint Grip. Un errore di token riporta <em>"Non autorizzato — token rifiutato"</em>; un errore di URL riporta <em>"Endpoint non trovato — controlla l'URL base"</em>.</p></div></details>

        <details class="faq-item"><summary>Cosa fa l'integrazione Zscaler?<span class="faq-tag">Integrazioni</span></summary>
            <div class="faq-body"><p>Quando <strong>Neghi</strong> un'app non autorizzata, la piattaforma può aggiungere il suo dominio web a una Categoria URL di blocco nel tuo account Zscaler in modo che le persone non possano raggiungerlo. Facendo clic su <strong>Consenti</strong> su un'app negata, in seguito la si inserisce come fornitore e si rimuove il blocco. Vedi <a href="#zscaler">Integrazione Blocco Zscaler</a>.</p></div></details>

        <details class="faq-item"><summary>Qual è la differenza tra Consenti, Nega e Ignora su un'app Shadow SaaS?<span class="faq-tag">Integrazioni</span></summary>
            <div class="faq-body"><p><strong>Consenti</strong> avvia l'onboarding dell'app come fornitore; <strong>Rifiuta</strong> la contrassegna come non autorizzata (e può bloccarla in Zscaler); <strong>Ignora</strong> la nasconde dall'elenco. Le app ignorate restano tali anche dopo le sincronizzazioni successive.</p></div></details>

        <details class="faq-item"><summary>Come trovo rapidamente una pagina o un'impostazione?<span class="faq-tag">Generale</span></summary>
            <div class="faq-body"><p>Premi <code>/</code> o <code>Ctrl+K</code>, oppure fai clic su <span class="btn-label">Cerca</span> in cima alla barra laterale, e digita una parte del nome.</p></div></details>

        <details class="faq-item"><summary>Chi può vedere il modulo GRC?<span class="faq-tag">Accesso</span></summary>
            <div class="faq-body"><p>Gli utenti nei gruppi <strong>Administrator</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong> vedono il modulo completo. I GRC Contributors vedono un menu GRC più breve con casella delle attività, questionario di valutazione e registro dei rischi. Se non vedi il modulo, chiedi al tuo amministratore di aggiungerti al gruppo giusto. Vedi <a href="#roles">Ruoli Utente &amp; Permessi</a>.</p></div></details>

        <details class="faq-item"><summary>Come attivo l'autenticazione a due fattori (2FA)?<span class="faq-tag">Account</span></summary>
            <div class="faq-body"><p>Apri <strong>Profilo</strong> e usa la scheda <strong>Autenticazione a Due Fattori (TOTP)</strong> per abilitarla con un'app di autenticazione come Google Authenticator o Microsoft Authenticator.</p></div></details>

        <details class="faq-item"><summary>Posso salvare o stampare questa documentazione?<span class="faq-tag">Generale</span></summary>
            <div class="faq-body"><p>Sì, può farlo un amministratore. Nel prodotto, apre <strong>Documentazione</strong> nella barra laterale sinistra (solo gli amministratori hanno questo collegamento) e fa clic su <strong>Scarica PDF</strong> in cima a quella pagina. Produce un documento formattato con una pagina di copertina, un indice dei contenuti e numeri di pagina.</p></div></details>

        <details class="faq-item"><summary>Come faccio a sapere quale versione sto usando?<span class="faq-tag">Generale</span></summary>
            <div class="faq-body"><p>Gli amministratori possono controllare <strong>Admin &rarr; Versione</strong>. Questa guida descrive la <strong>v3.1.0</strong>. Vedi <a href="#admin-updates">Aggiornamento della piattaforma</a>.</p></div></details>

    </div>
    <p class="faq-no-results" id="faqNoResults">Nessuna domanda corrisponde alla tua ricerca. Prova una parola chiave diversa.</p>
</div>


<!-- ================================================================
     TROUBLESHOOTING
     ================================================================ -->
<div class="doc-section" id="troubleshooting">
    <h2>Risoluzione dei Problemi</h2>

    <h3>Perché è importante l'onboarding tramite procurement (la regola VID &amp; Onboarding Procurement)</h3>
    <p>Questo è il singolo motivo più comune che impedisce a un fornitore di procedere, quindi vale la pena capirlo. Il pulsante <strong>Invia per Revisione</strong> di un fornitore in bozza <strong>non funzionerà</strong> finché due informazioni di procurement non sono registrate per il fornitore:</p>
    <ul>
        <li><strong>Onboarding Procurement = Sì</strong> &mdash; conferma che il fornitore è stato configurato e verificato attraverso il processo di procurement della tua organizzazione.</li>
        <li>Un <strong>ID Fornitore (VID)</strong> valido &mdash; il numero da 4&ndash;8 cifre che il procurement assegna al fornitore.</li>
    </ul>
    <p>Perché applicare questa regola? Perché il VID è la chiave condivisa che collega questo fornitore ai record di procurement, finanziari e contrattuali. Se il team cyber revisionasse e approvasse un fornitore che il procurement non aveva mai inserito, si finirebbe per avere fornitori duplicati o "fantasma", lavoro di sicurezza che non può essere ricondotto a un ordine di acquisto reale e report che non si conciliano. Richiedere prima l'onboarding procurement mantiene la revisione della sicurezza e il record di procurement che puntano allo stesso fornitore reale.</p>
    <div class="callout callout-warning">
        <strong>Come risolvere:</strong> Apri il fornitore e nella scheda <strong>Informazioni Fornitore</strong> imposta <strong>Onboarding Procurement</strong> su <strong>Sì</strong> e inserisci l'<strong>ID Fornitore (VID)</strong> di 4&ndash;8 cifre dal tuo sistema di procurement. Salva, poi fai di nuovo clic su <strong>Invia per Revisione</strong>. Se non hai ancora un VID, il fornitore non ha completato l'onboarding procurement &mdash; inizia da lì.
    </div>

    <h3>Problemi comuni e come risolverli</h3>
    <table class="doc-table">
        <tr><th>Sintomo</th><th>Causa probabile &amp; soluzione</th></tr>
        <tr><td>"Impossibile inviare: il fornitore deve essere inserito presso VSU prima dell'invio&hellip;"</td><td>Il campo <strong>Onboarding Procurement</strong> non è impostato su <strong>Sì</strong>. Impostalo su Sì nella scheda Informazioni Fornitore e salva.</td></tr>
        <tr><td>"Impossibile inviare: è richiesto un ID Fornitore (VID) valido (4-8 cifre)&hellip;"</td><td>L'<strong>ID Fornitore</strong> è mancante o non è di 4&ndash;8 cifre. Inserisci un VID valido dal procurement.</td></tr>
        <tr><td>"Solo le richieste in bozza possono essere inviate per la revisione."</td><td>Il fornitore è già oltre la Bozza. Puoi inviare solo una richiesta che è ancora in stato <strong>Bozza</strong>.</td></tr>
        <tr><td>Il pulsante <strong>Invia per Revisione</strong> non è visibile</td><td>Appare solo per i fornitori in <strong>Bozza</strong> quando hai il permesso di modifica.</td></tr>
        <tr><td>Il link <strong>Forza Revisione AI</strong> non appare</td><td>Imposta <strong>I Servizi Utilizzano AI</strong> su <strong>Sì</strong> nel fornitore prima di forzare la Revisione AI.</td></tr>
        <tr><td>"Troppi tentativi di accesso. Attendi qualche minuto e riprova."</td><td>Dal tuo indirizzo di rete sono arrivate troppe password errate per questo nome utente. Attendi, al massimo per la durata del blocco (30 minuti per impostazione predefinita), poi riprova con la password corretta.</td></tr><tr><td>"Account is locked. Please try again in ... minute(s)."</td><td>I tentativi errati hanno raggiunto il limite impostato in <strong>Admin &rarr; Generale</strong>. Attendi il tempo indicato, oppure chiedi a un amministratore di fare clic su <span class="btn-label">Sblocca</span> accanto al tuo nome in <strong>Admin &rarr; Utenti</strong>. Anche l'impostazione di una nuova password rimuove il blocco. Solo un super amministratore può sbloccare un account amministratore.</td></tr><tr><td>Non riesco a vedere il modulo GRC nella barra laterale</td><td>Devi essere nel gruppo <strong>Administrator</strong>, <strong>Cyber GRC</strong> o <strong>Auditor</strong>. Chiedi a un amministratore. I GRC Contributors vedono un menu GRC più breve: casella delle attività, questionario di valutazione e registro dei rischi.</td></tr>
        <tr><td>La mia modifica della lingua non è stata salvata</td><td>Assicurati di aver fatto clic su <strong>Aggiorna Lingua</strong> (non solo cambiato il menu a discesa) e che la lingua sia abilitata dal tuo amministratore.</td></tr>
        <tr><td>Il "Test Connessione" di Grip fallisce</td><td>Verifica che l'URL base termini con <code>/public/saas</code> e che il token API sia valido e aggiornato.</td></tr>
        <tr><td>Negare un'app Shadow SaaS non l'ha bloccata in Zscaler</td><td>Il blocco Zscaler deve essere abilitato e configurato, e la <strong>Categoria URL</strong> nominata deve già esistere in Zscaler.</td></tr>
        <tr><td>L'ufficio Approvvigionamento non ha ricevuto l'email di riepilogo</td><td>In <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Impostazioni email</span>, apri la scheda <strong>Approvvigionamenti</strong> e verifica che il riepilogo sia abilitato con dei destinatari, che il job <strong>Digest Aggiornamento Procurement</strong> sia attivo in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span> e che un'email di prova arrivi.</td></tr>
        <tr><td>Il pulsante Aggiorna dice "Could not fetch manifest"</td><td>Un problema di rete nel raggiungere il registro di immagini. In <strong>Admin &rarr; Versione</strong>, la scheda <strong>Server di aggiornamento</strong> mostra il nome del registro, che non può essere modificato. Verifica che il server possa raggiungere quell'indirizzo e, se il registro richiede un accesso, che le <strong>Registry credentials</strong> in quella pagina siano corrette.</td></tr>
        <tr><td>La sezione Legale non compare nella barra laterale</td><td>Attiva il modulo CCPA o CLM in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span> e controlla di appartenere al gruppo <strong>Legal</strong> (o a un altro gruppo che può usarlo).</td></tr>
        <tr><td>Non riesco a portare un contratto a Pronto per la firma</td><td>La versione più recente contiene ancora revisioni tracciate, commenti o testo nascosto, manca un'approvazione oppure è richiesta una revisione finale. La pagina del contratto indica il motivo.</td></tr>
        <tr><td>Non riesco a modificare un contratto o a caricarvi file</td><td>È bloccato per la firma, in attesa di firma o in uno stato in cui solo l'ufficio Legale può modificare. L'ufficio Legale può concedere a un utente Procurement l'accesso in modifica al contratto. Non è possibile quando il contratto è eseguito, scaduto o risolto.</td></tr>
        <tr><td>"Non collegato a un fornitore" su un contratto</td><td>Il fornitore è stato digitato ma non scelto dall'elenco. Modifica i dettagli del contratto, digita il nome e seleziona il fornitore.</td></tr>
        <tr><td>La revisione con IA non è disponibile su un contratto</td><td>Attiva la <span class="field-label">Revisione dei contratti con IA</span> in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Funzionalità</span> e configura una piattaforma in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Integrazione IA</span>. Anche il raggiungimento del limite mensile la blocca.</td></tr>
        <tr><td>Acrobat Sign risponde "invalid request" durante la connessione</td><td>Inserisci l'indirizzo proprio del tuo account in <span class="field-label">Indirizzo di accesso dell'account (facoltativo)</span>. Vedi <a href="#legal-clm-acrobat-sign">Connettore Adobe Acrobat Sign</a>.</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>Ancora bloccato?</strong> Annota il messaggio esatto sullo schermo e la pagina in cui ti trovavi, poi contatta l'amministratore della piattaforma. Gli amministratori possono consultare <strong>Admin &rarr; Log Attività</strong> per i dettagli.
    </div>
</div>


<!-- ================================================================
     GLOSSARY
     ================================================================ -->
<div class="doc-section" id="glossary">
    <h2>Glossario</h2>
    <table class="doc-table">
        <tr><th>Termine</th><th>Definizione</th></tr>
        <tr><td><strong>ACL</strong></td><td>Access Control List &mdash; definisce le azioni che gli utenti di un gruppo possono eseguire</td></tr>
        <tr><td><strong>Action Plan (Piano d'Azione)</strong></td><td>Una scheda per fornitore per pianificare azioni di follow-up (contatto, invio valutazione, forzatura revisione annuale) con date di scadenza, responsabili e note di stato; attivata quotidianamente dal job Vendor Remediation Schedule</td></tr>
        <tr><td><strong>AI Review</strong></td><td>Uno stato di onboarding fornitore per i fornitori i cui servizi usano AI, tracciati separatamente durante la revisione</td></tr>
        <tr><td><strong>Valutazione</strong></td><td>Una verifica di conformità riferita a un momento preciso, basata sul questionario unificato</td></tr>
        <tr><td><strong>CCPA</strong></td><td>California Consumer Privacy Act: una legge che riconosce ai residenti in California diritti sulle proprie informazioni personali e stabilisce clausole per i contratti con i fornitori (vedi <a href="#legal-ccpa">Fornitori CCPA</a>)</td></tr>
        <tr><td><strong>Certificato di completamento</strong></td><td>La registrazione di chi ha firmato un contratto, quando e come, aggiunta a un contratto firmato</td></tr>
        <tr><td><strong>CIS Controls</strong></td><td>Controlli del Center for Internet Security &mdash; un insieme di best practice di sicurezza ordinate per priorità</td></tr>
        <tr><td><strong>CLM</strong></td><td>Contract Lifecycle Management (gestione del ciclo di vita dei contratti): il modulo per redigere, negoziare, firmare e rinnovare i contratti (vedi <a href="#legal-contracts">Contratti (CLM)</a>)</td></tr>
        <tr><td><strong>CMMC</strong></td><td>Cybersecurity Maturity Model Certification &mdash; richiesta per i contractor del Dipartimento della Difesa degli Stati Uniti</td></tr>
        <tr><td><strong>COI</strong></td><td>Certificato di assicurazione: prova della copertura di cui dispone un fornitore (vedi <a href="#legal-clm-insurance">Certificati di assicurazione</a>)</td></tr>
        <tr><td><strong>Stato di conformità</strong></td><td>Se un requisito è Conforme, Parziale, Non conforme, Non applicabile o Non valutato</td></tr>
        <tr><td><strong>Controllo</strong></td><td>Una misura di sicurezza specifica implementata per soddisfare i requisiti di conformità</td></tr>
        <tr><td><strong>Crosswalk</strong></td><td>Una mappatura tra due framework che mostra quali requisiti si sovrappongono</td></tr>
        <tr><td><strong>CSF</strong></td><td>NIST Cybersecurity Framework &mdash; un framework di gestione del rischio di sicurezza informatica ampiamente utilizzato</td></tr>
        <tr><td><strong>Custom Field / Custom Data (Campo Personalizzato / Dati Personalizzati)</strong></td><td>Un campo di onboarding specifico dell'organizzazione senza una colonna fornitore standard; acquisito per fornitore e mostrato nella scheda Dati Personalizzati del fornitore, con visibilità per ruolo (vedi <a href="#custom-onboarding">Campi di Onboarding Personalizzati</a>)</td></tr>
        <tr><td><strong>Dominio</strong></td><td>Una categoria di domande sulla sicurezza (es. Governance, Identity &amp; Access Management)</td></tr>
        <tr><td><strong>Prova</strong></td><td>Documenti, screenshot o file che comprovano un'affermazione di conformità</td></tr>
        <tr><td><strong>FAIR</strong></td><td>Factor Analysis of Information Risk &mdash; una metodologia di analisi quantitativa del rischio</td></tr>
        <tr><td><strong>FairScore</strong></td><td>Il punteggio di maturità complessivo calcolato dalle risposte della valutazione. Sullo schermo è indicato come <strong>Punteggio di maturità CSF</strong></td></tr>
        <tr><td><strong>Riscontro</strong></td><td>Un problema scoperto durante un audit (non conformità, osservazione, opportunità o punto di forza)</td></tr>
        <tr><td><strong>Framework</strong></td><td>Uno standard di conformità come SOC 2, ISO 27001, PCI DSS, ecc.</td></tr>
        <tr><td><strong>Lacuna (CCPA)</strong></td><td>Una risposta in un questionario del fornitore che non soddisfa il requisito, elencata con il riferimento normativo e la gravità</td></tr>
        <tr><td><strong>GRC</strong></td><td>Governance, Risk, and Compliance (governance, rischio e conformità)</td></tr>
        <tr><td><strong>Grip</strong></td><td>Grip Security &mdash; un servizio che scopre le app SaaS in uso; può alimentare l'elenco Shadow SaaS (vedi <a href="#shadow-saas-grip">Integrazione Grip Shadow SaaS</a>)</td></tr>
        <tr><td><strong>Hero</strong></td><td>HERO Security &mdash; un servizio alternativo di scoperta Shadow SaaS che può alimentare l'elenco Shadow SaaS (si esclude a vicenda con Grip; vedi <a href="#shadow-saas-hero">Integrazione Hero Shadow SaaS</a>)</td></tr>
        <tr><td><strong>HIPAA</strong></td><td>Health Insurance Portability and Accountability Act &mdash; legge statunitense sulla protezione dei dati sanitari</td></tr>
        <tr><td><strong>ISO 27001</strong></td><td>Standard internazionale per i sistemi di gestione della sicurezza delle informazioni</td></tr>
        <tr><td><strong>Valutazione di maturità</strong></td><td>Un punteggio che indica quanto è matura una pratica di sicurezza: da 1 (Iniziale) a 4 (Gestito) per impostazione predefinita, o fino a 5 con un modello di maturità personalizzato</td></tr>
        <tr><td><strong>Termine di preavviso</strong></td><td>L'ultimo giorno utile per comunicare alla controparte che un contratto non sarà rinnovato</td></tr>
        <tr><td><strong>NIST 800-171</strong></td><td>Linee guida NIST per la protezione delle Informazioni Non Classificate Controllate (CUI)</td></tr>
        <tr><td><strong>PCI DSS</strong></td><td>Payment Card Industry Data Security Standard (standard di sicurezza dei dati del settore delle carte di pagamento)</td></tr>
        <tr><td><strong>Playbook</strong></td><td>La posizione dell'ufficio Legale su ogni clausola contrattuale: formulazione preferita, alternativa e linea rossa</td></tr>
        <tr><td><strong>PII</strong></td><td>Personally Identifiable Information &mdash; Informazioni di Identificazione Personale (nomi, email, indirizzi, ecc.)</td></tr>
        <tr><td><strong>Onboarding dell'approvvigionamento</strong></td><td>Conferma (Sì/No) che un fornitore è stato registrato tramite il processo di approvvigionamento; obbligatoria, insieme a un VID valido, prima che un fornitore possa essere inviato in revisione. (Alcuni modelli più vecchi la chiamano "VSU Onboarded".)</td></tr>
        <tr><td><strong>Redline</strong></td><td>Una copia di un contratto che mostra ogni modifica come revisione tracciata</td></tr>
        <tr><td><strong>Requisito</strong></td><td>Una clausola o un obiettivo di controllo specifico all'interno di un framework di conformità</td></tr>
        <tr><td><strong>Runbook</strong></td><td>Una checklist in una pagina di contratto per un tema specifico, come il CCPA</td></tr>
        <tr><td><strong>SaaS</strong></td><td>Software as a Service &mdash; applicazioni cloud accessibili tramite web</td></tr>
        <tr><td><strong>Shadow SaaS</strong></td><td>App SaaS usate nell'organizzazione che non sono mai state formalmente approvate o valutate</td></tr>
        <tr><td><strong>Firmatario autorizzato</strong></td><td>Una persona che firma i contratti per conto dell'azienda all'interno dell'app</td></tr>
        <tr><td><strong>SOC 2</strong></td><td>Service Organization Control Type 2 &mdash; criteri di trust services per le organizzazioni di servizi</td></tr>
        <tr><td><strong>SPII</strong></td><td>Sensitive PII &mdash; PII Sensibili (codici fiscali, dati finanziari, cartelle cliniche)</td></tr>
        <tr><td><strong>SRS</strong></td><td>Security Risk Scorecard &mdash; la valutazione/il voto di sicurezza esterno della piattaforma per un fornitore</td></tr>
        <tr><td><strong>SSC (SecurityScorecard)</strong></td><td>Un voto di sicurezza in lettere di terze parti (A&ndash;F) mostrato per le app e i fornitori scoperti da Grip quando Grip è connesso</td></tr>
        <tr><td><strong>Subprocessor (Subprocessore)</strong></td><td>Il fornitore a valle di un fornitore; lo stesso subprocessore condiviso tra più dei tuoi fornitori indica una concentrazione della catena di approvvigionamento (vedi <a href="#tprm-fourth-party">Rischio di Quarte Parti</a>)</td></tr>
        <tr><td><strong>Tier</strong></td><td>Quanto è critico un fornitore per te, impostato durante la revisione cyber: Livello 1 Critico (ricalcolato ogni mese), Livello 2 Standard (ricalcolato ogni 90 giorni) o Livello 3 Priorità bassa (ricalcolato ogni anno)</td></tr><tr><td><strong>TPRM</strong></td><td>Third Party Risk Management</td></tr>
        <tr><td><strong>Domanda Unificata</strong></td><td>Una singola domanda di sicurezza che mappa ai requisiti su più framework</td></tr>
        <tr><td><strong>VID</strong></td><td>Vendor ID &mdash; un identificatore di 4&ndash;8 cifre assegnato a un fornitore dal tuo sistema di procurement</td></tr>
        <tr><td><strong>VSU</strong></td><td>La funzione di procurement/configurazione-fornitore; "inserito presso VSU" significa che il fornitore ha completato l'Onboarding Procurement</td></tr>
        <tr><td><strong>Zscaler</strong></td><td>Un servizio di sicurezza web che può bloccare i domini dei siti web; integrato in modo che le app non autorizzate possano essere bloccate su Nega (vedi <a href="#zscaler">Blocco Zscaler</a>)</td></tr>
    </table>
</div>


                </div><!-- /.doc-body -->

                <!-- Sticky right-side TOC (screen only) -->
                <nav class="doc-sidebar-toc" id="sidebarToc">
                    <h4>Per Iniziare</h4>
                    <a href="#overview">Panoramica della Piattaforma</a>
                    <a href="#navigation">Navigazione nella Barra Laterale</a>
                    <a href="#roles">Ruoli Utente &amp; Permessi</a>
                    <a href="#first-login">Il Tuo Primo Accesso</a>
                    <a href="#whats-new">Novità nella versione 3.1.0</a>
                    <a href="#language">Cambiare la Lingua</a>
                    <a href="#dashboard-modules">Il tuo profilo e la dashboard</a>
                    <a href="#question-types">Tipi di Domanda Telefono &amp; VAT</a>

                    <h4>GRC — Guida Rapida</h4>
                    <a href="#grc-overview">Cos'è GRC?</a>
                    <a href="#grc-getting-started">Per Iniziare</a>
                    <a href="#grc-step1">Passo 1: Crea Valutazione</a>
                    <a href="#grc-step2">Passo 2: Rispondi alle Domande</a>
                    <a href="#grc-step3">Passo 3: Carica Prove</a>
                    <a href="#grc-step4">Passo 4: Visualizza Punteggi</a>
                    <a href="#grc-step5">Passo 5: Genera Report</a>

                    <h4>GRC — Funzionalità</h4>
                    <a href="#grc-fairscore">Punteggio di Maturità CSF</a>
                    <a href="#grc-gaps">Analisi delle Lacune</a>
                    <a href="#grc-frameworks">Framework</a>
                    <a href="#grc-controls">Controlli Interni</a>
                    <a href="#grc-crosswalk">Crosswalk dei Framework</a>
                    <a href="#grc-evidence">Libreria delle Prove</a>
                    <a href="#grc-policies">Gestione Policy</a>
                    <a href="#grc-audits">Audit &amp; Riscontri</a>
                    <a href="#grc-risks">Registro dei Rischi</a>
                    <a href="#grc-monitors">Monitor Continui</a>
                    <a href="#grc-tasks">Casella delle Attività</a>
                    <a href="#grc-dashboard">Dashboard GRC</a>

                    <h4>Modulo TPRM</h4>
                    <a href="#tprm-overview">Cos'è TPRM?</a>
                    <a href="#tprm-add-vendor">Aggiungere un Fornitore</a>
                    <a href="#tprm-lifecycle">Ciclo di Vita del Fornitore</a>
                    <a href="#assessment-respondent">Rispondente alla valutazione</a>
                    <a href="#assessment-stakeholder-copy">Invia valutazione alle parti interessate</a>
                    <a href="#tprm-assessments">Valutazioni dei Fornitori</a>
                    <a href="#assessment-forms">Moduli di Valutazione &amp; Compilazione AI</a>
                    <a href="#tprm-action-plan">Piano d'Azione Fornitore</a>
                    <a href="#alternate-stakeholders">Stakeholder Alternativo</a>
                    <a href="#tprm-srs">Punteggio SRS</a>
                    <a href="#tprm-fair">Analisi FAIR</a>
                    <a href="#tprm-fourth-party">Rischio di Quarte Parti</a>
                    <a href="#tprm-shadow-saas">Shadow SaaS</a>
                    <a href="#shadow-saas-requests">Richieste Shadow SaaS</a>
                    <a href="#shadow-saas-privacy-alerts">Avvisi sulla privacy Shadow SaaS</a>

                    <h4>Onboarding &amp; Procurement</h4>
                    <a href="#onboarding-workflow">Onboarding Fornitore</a>
                    <a href="#custom-onboarding">Campi di Onboarding Personalizzati</a>
                    <a href="#ai-review">Revisione AI</a>
                    <a href="#procurement-cyber-status">Stato Cyber Procurement</a>
                    <a href="#shadow-saas-grip">Integrazione Grip Shadow SaaS</a>
                    <a href="#posture-management-role">Ruolo Posture Management (Grip)</a>
                    <a href="#shadow-saas-hero">Integrazione Hero Shadow SaaS</a>
                    <a href="#zscaler">Blocco Zscaler</a>
                    <a href="#breach-alerts">Avvisi di Violazione / Cyber</a>

                    <h4>Legale: CCPA e contratti</h4>
                    <a href="#legal-overview">La sezione Legale</a>
                    <a href="#legal-ccpa">Fornitori CCPA</a>
                    <a href="#legal-contracts">Contratti (CLM)</a>
                    <a href="#legal-clm-create">Creare e trovare contratti</a>
                    <a href="#legal-clm-ai">Playbook, IA e runbook</a>
                    <a href="#legal-clm-word">Word per il Web</a>
                    <a href="#legal-contract-portal">Link sicuro</a>
                    <a href="#legal-nda">NDA self-service</a>
                    <a href="#employee-ndas">Accordi di riservatezza dei dipendenti</a>
                    <a href="#legal-clm-final-review">Revisione finale</a>
                    <a href="#legal-clm-approval-rules">Regole di approvazione</a>
                    <a href="#legal-contract-signature">Firma elettronica</a>
                    <a href="#legal-clm-signing-authorities">Firmatari autorizzati</a>
                    <a href="#legal-clm-docusign">Connettore DocuSign</a>
                    <a href="#legal-clm-acrobat-sign">Connettore Acrobat Sign</a>
                    <a href="#legal-clm-execution-evidence">Prove di firma</a>
                    <a href="#legal-clm-renewals">Rinnovi e comunicazioni</a>
                    <a href="#legal-clm-insurance">Certificati di assicurazione</a>
                    <a href="#legal-clm-terms">Condizioni vigenti</a>
                    <a href="#legal-clm-obligations">Obblighi dopo la firma</a>
                    <a href="#legal-clm-credits">Crediti di servizio per le interruzioni</a>
                    <a href="#legal-clm-library">Modelli e clausole approvate</a>
                    <a href="#legal-clm-term-search">Cercare contratti per condizione</a>
                    <a href="#legal-clm-access">Politica di accesso ai contratti</a>
                    <a href="#legal-clm-account-changes">Compiti quando cambiano gli account</a>
                    <a href="#legal-clm-import">Importazione dei contratti</a>
                    <a href="#legal-clm-delete">Eliminazione di un contratto</a>
                    <a href="#legal-clm-settings">Impostazioni CLM</a>

                    <h4>Portale Admin</h4>
                    <a href="#admin-pages">Orientarsi</a>
                    <a href="#admin-general">Impostazioni Generali</a>
                    <a href="#admin-branding">Branding &amp; Tema</a>
                    <a href="#admin-super-admin">Livello Super-Admin</a>
                    <a href="#admin-users">Gestione Utenti</a>
                    <a href="#admin-acl-groups">Gruppi ACL</a>
                    <a href="#admin-templates">Template di Valutazione</a>
                    <a href="#admin-risk-scoring">Punteggio Rischio &amp; Maturità</a>
                    <a href="#workflow-rules">Regole Workflow</a>
                    <a href="#admin-ai-costs">Utilizzo e Costi IA</a>
                    <a href="#admin-email">Configurazione Email</a>
                    <a href="#admin-saml">SAML / SSO</a>
                    <a href="#admin-ai">Integrazione AI</a>
                    <a href="#admin-backup">Backup di Database di Grandi Dimensioni</a>
                    <a href="#admin-updates">Aggiornamento della Piattaforma</a>

                    <h4>Aiuto &amp; Riferimento</h4>
                    <a href="#faq">FAQ</a>
                    <a href="#troubleshooting">Risoluzione dei Problemi</a>
                    <a href="#glossary">Glossario</a>
                </nav>

