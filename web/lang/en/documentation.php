
                <!-- Print-only: Cover Page -->
                <div class="print-cover">
                    <img class="cover-logo" src="<?php echo e($logoUrl); ?>" alt="Logo">
                    <div class="cover-rule"></div>
                    <h1>Platform Documentation</h1>
                    <div class="cover-edition">Governance, Risk &amp; Compliance &bull; Third Party Risk Management</div>
                    <div class="cover-version">Version 3.1.0</div>
                    <div class="cover-rule-bottom"></div>
                    <div class="cover-meta">
                        <strong>Date:</strong> <?php echo date('F j, Y'); ?><br>
                        <strong>Classification:</strong> Internal Use Only<br>
                        <strong>Prepared by:</strong> GRC Administration Team
                    </div>
                </div>

                <!-- Print-only: Introduction & Purpose -->
                <div class="print-intro">
                    <h2>Introduction</h2>

                    <h3>Purpose</h3>
                    <p>This document provides comprehensive documentation for the Fair TPRM &amp; GRC Platform. It serves as both a user guide and a reference manual for all personnel involved in third-party risk management, governance, risk assessment, and compliance operations.</p>
                    <p>The intended audience includes GRC analysts, compliance officers, auditors, IT security staff, procurement teams, and system administrators. Whether you are conducting your first compliance assessment or managing an ongoing audit program, this guide provides the step-by-step instructions you need.</p>

                    <h3>Scope</h3>
                    <p>This documentation covers the following platform modules and capabilities:</p>
                    <ul>
                        <li><strong>TPRM Module</strong>: third-party vendor onboarding, risk tiering, security assessments, quantitative risk analysis (FAIR), external security scoring, breach alerts, fourth-party risk and Shadow SaaS discovery</li>
                        <li><strong>Legal</strong>: California privacy (CCPA) scoping of vendors, and Contract Lifecycle Management (CLM) from the first draft to signature, renewal and termination</li>
                        <li><strong>GRC Module</strong>: unified compliance assessments across multiple frameworks (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, NIST 800-171), internal controls, evidence, policies, audits, risk register, continuous monitoring and maturity scoring</li>
                        <li><strong>Admin Portal</strong>: system configuration, users and groups, branding, email, single sign-on, integrations, and AI</li>
                    </ul>

                    <h3>How to Use This Guide</h3>
                    <p>This guide follows the contents list. <strong>Getting Started</strong> covers navigation, user roles and your first login. <strong>GRC</strong> walks through a compliance assessment from creation to report. <strong>TPRM Module</strong> and <strong>Onboarding &amp; Procurement</strong> cover vendor risk management. <strong>Legal</strong> covers CCPA and contracts (CLM). <strong>Admin Portal</strong> covers system administration.</p>
                    <p>If you are new to the platform, start with the <em>Getting Started</em> section and then follow the five-step GRC Quick Start Guide. Each step includes exact, click-by-click instructions.</p>

                    <h3>Document Conventions</h3>
                    <p>Throughout this document, the following conventions are used:</p>
                    <ul>
                        <li><strong>Bold text</strong> indicates important concepts or emphasis</li>
                        <li><code>Code formatting</code> indicates values you type or system-generated references</li>
                        <li>Numbered step lists indicate sequential procedures to follow in order</li>
                        <li>Callout boxes provide tips, warnings, and important context</li>
                    </ul>
                </div>

                <!-- Print-only: Table of Contents (populated by JS) -->
                <div class="print-toc">
                    <h2>Table of Contents</h2>
                    <div id="tocBody"></div>
                </div>

                <!-- Main content body -->
                <div class="doc-body">

                <h1>Platform Documentation</h1>
                <p class="doc-subtitle">Fair TPRM &amp; GRC Platform &mdash; Version 3.1.0 &mdash; Last updated: <?php echo date('F j, Y'); ?></p>

                <div style="margin-bottom:20px;">
                    <button class="btn-doc" id="printBtn">Download PDF</button>
                </div>

<!-- old doc-toc removed — print-toc above now serves as the on-screen TOC -->


<!-- ================================================================
     GETTING STARTED
     ================================================================ -->
<div class="doc-section" id="overview">
    <h2>Platform Overview</h2>
    <p>This platform brings vendor risk, contracts and compliance together in one place:</p>
    <ul>
        <li><strong>TPRM (Third Party Risk Management)</strong> &mdash; Track, assess, and score your vendors and suppliers. Understand the security risk each vendor poses to your organization.</li>
        <li><strong>GRC (Governance, Risk &amp; Compliance)</strong> &mdash; Manage compliance frameworks (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, and more), answer a single unified questionnaire that covers all frameworks simultaneously, track internal controls, upload evidence, manage policies, and run audits.</li>
        <li><strong>Legal (CCPA and CLM)</strong>: two optional modules inside TPRM. The CCPA module finds vendors that handle personal information of California residents and tracks their privacy gaps. Contract Lifecycle Management (CLM) keeps contracts, versions, approvals, signatures and renewals. An administrator turns them on under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>. See <a href="#legal-overview">The Legal Section</a>.</li>
    </ul>
    <p>Administrators also have access to the <strong>Admin Portal</strong> for system configuration, user management, integrations, and maintenance.</p>

    <div class="callout callout-success">
        <strong>Key Concept &mdash; One Assessment, Many Frameworks:</strong> The GRC module uses a <em>unified assessment questionnaire</em> with 173 questions across 15 security domains. When you answer these questions once, the platform automatically calculates your compliance percentage against every supported framework (SOC 2, ISO 27001, PCI DSS, etc.) &mdash; no duplicate work required.
    </div>
</div>

<div class="doc-section" id="navigation">
    <h2>Navigating the Sidebar</h2>
    <p>The left sidebar is your primary navigation tool. It is organized into collapsible modules and sections:</p>
    <ol class="steps">
        <li>At the top are your company logo and a <span class="btn-label">Search</span> button. It opens the <strong>Go to</strong> box, which finds any page or setting by name. You can also press <code>/</code> or <code>Ctrl+K</code> anywhere.</li>
        <li>If you sign contracts for your company, <span class="menu-label">Pending Signatures</span> comes next, with a count of the contracts waiting for you.</li>
        <li>Below that are two collapsible module headers: <span class="menu-label">TPRM Module</span> and <span class="menu-label">GRC Module</span>. Click a header to expand or collapse it. Your browser remembers which modules are open.</li>
        <li>Inside each module are collapsible <strong>sections</strong> (for example "Stakeholders", "Legal" or "Compliance"). Click a section title to see the links inside. Administrators see a gear on some section titles; it opens the settings of that area.</li>
        <li>At the bottom are <span class="menu-label">Dashboard</span>, <span class="menu-label">Profile</span>, <span class="menu-label">Documentation</span> (this page, administrators only) and <span class="menu-label">Administration</span> (administrators only).</li>
    </ol>
    <p>You see only the pages your groups allow, so your sidebar can be shorter than the tables below.</p>

    <h3>TPRM Module Sidebar Structure</h3>
    <table class="doc-table">
        <tr><th>Section</th><th>Pages Inside</th><th>What It Contains</th></tr>
        <tr><td><strong>Breach / Cyber Alerts</strong></td><td>Breach Alerts</td><td>Breach and threat signals about your vendors</td></tr>
        <tr><td><strong>Stakeholders</strong></td><td>Vendor Onboarding, New Request</td><td>The vendor list, and the form for a new vendor</td></tr>
        <tr><td><strong>Annual Reviews</strong></td><td>Vendor Reviews</td><td>Vendors whose yearly review is due, overdue or done</td></tr>
        <tr><td><strong>Case Management</strong></td><td>Opened Cases, Assigned to Me, Closed Cases, Expiring Contracts, Cyber To-Do</td><td>Follow-up work on vendors, contracts about to expire, and the cyber team's task list</td></tr>
        <tr><td><strong>Procurement</strong></td><td>Contracts, Cyber Status</td><td>Contract documents filed with vendors, and where each cyber review stands</td></tr>
        <tr><td><strong>Legal</strong></td><td>Contracts (CLM), Contract dashboard, CCPA Vendors</td><td>Shown only when an administrator has turned the modules on. See <a href="#legal-overview">The Legal Section</a></td></tr>
        <tr><td><strong>Modules</strong></td><td>FAIR Analysis, SRS Scoring, 4th Party Risk, CVE Search, Subprocessors, Shadow SaaS</td><td>Risk analysis, security ratings, supply-chain risk and discovered SaaS apps. More Shadow SaaS pages appear when Grip is connected</td></tr>
        <tr><td><strong>Vendor Assessments</strong></td><td>All Assessments, Pending, In Progress</td><td>The questionnaires sent to vendors</td></tr>
    </table>
    <p>A user whose only group is Stakeholder sees a shorter menu: Dashboard, My Vendors, Vendor Tasks, Required Annual Review and New Request.</p>

    <h3>GRC Module Sidebar Structure</h3>
    <p>When you expand <span class="menu-label">GRC Module</span>, you will see these sections:</p>
    <table class="doc-table">
        <tr><th>Section</th><th>Pages Inside</th><th>What It Contains</th></tr>
        <tr><td><strong>Compliance</strong></td><td>GRC Dashboard, Frameworks, Internal Controls, Framework Crosswalk</td><td>Your compliance posture overview, framework management, control library, and cross-framework mapping</td></tr>
        <tr><td><strong>Evidence &amp; Monitoring</strong></td><td>Evidence Library, Continuous Monitors</td><td>Upload and manage compliance evidence; configure automated compliance checks</td></tr>
        <tr><td><strong>Policy Management</strong></td><td>Policies</td><td>Create, version, approve, and publish organizational policies</td></tr>
        <tr><td><strong>Assessment &amp; Audit</strong></td><td>CSF Maturity Score, Assessment Questionnaire, Task Inbox, Audits, Risk Register, Gaps</td><td>The unified assessment questionnaire, maturity dashboards, audits with their findings, risks and gaps</td></tr>
    </table>
    <p>For the pages of the Admin Portal, see <a href="#admin-pages">Finding Your Way in the Admin Portal</a>.</p>
</div>

<div class="doc-section" id="roles">
    <h2>User Roles &amp; Permissions</h2>
    <p>Users are assigned to one or more <strong>ACL Groups</strong> that determine what they can see and do. An administrator assigns groups via <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> &rarr; <span class="btn-label">Groups</span> button.</p>
    <table class="doc-table">
        <tr><th>Group</th><th>What You Can Do</th></tr>
        <tr><td><strong>Administrator</strong></td><td>All modules, admin settings and user management. A few pages are kept for super administrators, see <a href="#admin-super-admin">Super-Admin Account Tier</a></td></tr>
        <tr><td><strong>Cyber TPRM</strong></td><td>Full access to vendor risk: create and edit vendors, run assessments, FAIR analysis, scoring. Reads and comments on contracts. In the Admin Portal: Workflow Rules, Template Builder and Field Reference</td></tr>
        <tr><td><strong>Cyber GRC</strong></td><td>Full access to the GRC module &mdash; manage frameworks, run assessments, upload evidence, manage policies, run audits, manage risks</td></tr>
        <tr><td><strong>GRC Contributors</strong></td><td>Limited GRC access &mdash; complete assigned tasks, provide evidence, answer assigned assessment questions, and view the remediation plans and risks assigned to you</td></tr>
        <tr><td><strong>Auditor</strong></td><td><strong>Read-only access</strong> to both TPRM and GRC modules &mdash; can view everything, download evidence, and generate reports, but cannot create, edit, or delete. On a vendor page this includes Documents, Assessments and Case Management; every download is logged.</td></tr>
        <tr><td><strong>Procurement</strong></td><td>Create and manage vendor onboarding requests, upload vendor documents, follow the cyber review, and file contract requests for Legal</td></tr>
        <tr><td><strong>Legal</strong></td><td>Procurement's access to vendors, plus CCPA vendors, sending legal assessments and reviewing their gaps, managing contracts (CLM), reading a vendor's FAIR and SRS details for negotiations, and performing FAIR analyses of vendors (each person edits only their own)</td></tr>
        <tr><td><strong>Authorized Signers</strong></td><td>Only while CLM is on: sign contracts for the company in the app when Legal assigns them. See <a href="#legal-clm-signing-authorities">Authorized Signers</a></td></tr>
        <tr><td><strong>Stakeholder</strong></td><td>View their own vendor requests and respond to tasks assigned to them. On a vendor's page they do not get the Assessments, Risks, Documents or Subprocessors tabs.</td></tr>
        <tr><td><strong>Posture Management</strong></td><td>Only while Grip is connected: see Shadow SaaS <strong>Posture Management</strong> and <strong>ITDR</strong> for the connected SaaS tenants an administrator grants, and <strong>request</strong> waivers for their findings. See <a href="#posture-management-role">Posture Management Role</a>.</td></tr>
    </table>

    <div class="callout callout-info">
        <strong>To see the GRC module in the sidebar:</strong> You must be in the <strong>Administrator</strong>, <strong>Cyber GRC</strong>, or <strong>Auditor</strong> group. If you do not see the GRC Module in the sidebar, ask your administrator to add you to one of these groups. GRC Contributors see a shorter GRC menu: Task Inbox, Assessment Questionnaire and Risk Register.
    </div>
</div>

<div class="doc-section" id="first-login">
    <h2>Your First Login</h2>
    <ol class="steps">
        <li>Open your web browser and navigate to your platform URL (e.g., <code>https://tprm.yourcompany.com</code>).</li>
        <li>Enter your <span class="field-label">Username</span> and <span class="field-label">Password</span> provided by your administrator.</li>
        <li>If two-factor authentication (TOTP) is enabled for your account, open your authenticator app (Google Authenticator, Microsoft Authenticator, etc.) and enter the 6-digit code when prompted.</li>
        <li>You will land on the <strong>Dashboard</strong>. The top bar shows "Welcome, [Your Name]" with links to Admin (if you are an administrator), Profile, and Logout.</li>
        <li>Look at the left sidebar. If you are in the <strong>Administrator</strong>, <strong>Cyber GRC</strong>, or <strong>Auditor</strong> group, you will see <span class="menu-label">GRC Module</span> in the sidebar. Click it to expand the GRC navigation. GRC Contributors also see it, with a shorter list of pages.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/dashboard.png" alt="The platform dashboard after logging in" loading="lazy">
        <figcaption><strong>The Dashboard.</strong> After signing in you land here. The top bar (upper right) has <strong>Profile</strong> and <strong>Logout</strong>, plus <strong>Admin</strong> if you are an administrator. The left sidebar is your main menu, and the cards show the modules your groups can open.</figcaption>
    </figure>
</div>


<!-- ================================================================
     WHAT'S NEW IN 3.1.0
     ================================================================ -->
<div class="doc-section" id="whats-new">
    <h2>What's New in Version 3.1.0</h2>
    <p>Version 3.1.0 moves the platform to a new operating system and database server and extends <strong>contract management (CLM)</strong>. Each item links to its full walkthrough in this guide.</p>
    <table class="doc-table">
        <tr><th>New Feature</th><th>What It Does</th><th>Who It's For</th></tr>
        <tr><td><strong><a href="#admin-updates">Ubuntu 26.04 LTS and MariaDB 11.8</a></strong></td><td>A new operating system and database server. Upgrade on the host, and back up first: the database upgrade cannot be reversed.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Contract access policy</a></strong></td><td>One policy decides who reads, reviews and manages contracts: Small team or Enterprise, restricted contracts with a named access list, and exceptional access with a reason and a second-person review.</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-account-changes">Contract duties when an account changes</a></strong></td><td>When a person is deactivated, deleted or loses a role, their approvals, ownerships and signatures go to a queue for Legal; nothing is reassigned automatically.</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-approval-rules">Approval rules and steps</a></strong></td><td>Rules by contract type and value name who must approve, in up to five ordered steps, before a version is locked or sent for signature.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-execution-evidence">Execution evidence and corrections</a></strong></td><td>Record a signed copy found later, correct the signing details with a reason, or rescind a wrong record with a second person's confirmation.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-docusign">DocuSign connector</a></strong></td><td>Send the locked version through your own DocuSign account; the completed PDF is fetched, checked and filed, and the contract becomes Executed.</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-acrobat-sign">Adobe Acrobat Sign connector</a></strong></td><td>Send the locked version through your own Acrobat Sign account; the signed copy and its audit report come back into the contract.</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-import">Import executed contracts</a></strong></td><td>Bring signed contracts over from another system with a ZIP or CSV file, check a preview, then activate them.</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-terms">Effective terms</a></strong></td><td>See which agreement's term governs a contract on a chosen day, with the quoted passage.</td><td>Legal, Procurement</td></tr>
        <tr><td><strong><a href="#legal-clm-access">Temporary read access</a></strong></td><td>Let one person read one contract until a date, at most 30 days away.</td><td>Legal, Procurement, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-delete">Deleting a contract</a></strong></td><td>Two people must agree, and a deletion record is kept.</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#admin-users">Departed users</a></strong></td><td>When a person is removed, everything they were responsible for is listed and can be handed to someone else.</td><td>Admins</td></tr>
    </table>

    <h3>Added in 2.6.2 and 3.0.1</h3>
    <table class="doc-table">
        <tr><th>New Feature</th><th>What It Does</th><th>Who It's For</th></tr>
        <tr><td><strong><a href="#legal-ccpa">CCPA Vendors</a></strong></td><td>Find vendors in scope for the California Consumer Privacy Act, send the CCPA questionnaire and track gaps.</td><td>Legal, Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#legal-contracts">Contracts (CLM)</a></strong></td><td>Contract statuses from Intake to Executed, every version kept exactly, Word redlines, detection of changes made without track changes, approve or push back on the other party's edits, internal comments, optional AI review, and a tamper-evident log.</td><td>Legal, Procurement</td></tr>
        <tr><td><strong><a href="#legal-contract-portal">Secure link for the other party</a></strong></td><td>Share a contract version through an expiring link protected by an emailed code; they download, upload their reply, message you or confirm they agree.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-contract-signature">Electronic signature</a></strong></td><td>Send the locked version for signature: emailed code, consent, open the PDF, type a name; a certificate of completion is added and the PDF is sealed, with an optional trusted timestamp.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#admin-super-admin">Super-Admin account tier</a></strong></td><td>Only Super Admins can create, edit, or delete other administrator accounts.</td><td>Super Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-renewals">Renewals and notices</a></strong></td><td>Notice deadlines, renewal decisions, email alerts, notice letters and proof that a notice was sent.</td><td>Legal, Procurement</td></tr>
        <tr><td><strong><a href="#legal-clm-ai">Playbook, AI review and runbooks</a></strong></td><td>Check a contract against Legal's own positions, ask questions about it, and add missing protections as tracked changes.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-insurance">Certificates of insurance</a></strong></td><td>Ask vendors for their certificate and compare it with the cover the contract requires.</td><td>Legal</td></tr>
        <tr><td><strong><a href="#tprm-srs">More security rating sources</a></strong></td><td>Bitsight, SecurityScorecard and Black Kite can supply the vendor scores.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#navigation">Search box and settings home</a></strong></td><td>Press <code>/</code> or <code>Ctrl+K</code> to find any page. Admin settings are grouped by area.</td><td>Everyone</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Dark mode</a></strong></td><td>Light, dark, or match your device.</td><td>Everyone</td></tr>
        <tr><td><strong><a href="#language">Language settings</a></strong></td><td>Use the platform in 8 languages. Each person picks their own language; admins choose which languages are available.</td><td>Everyone</td></tr>
        <tr><td><strong><a href="#onboarding-workflow">Procurement Onboarding &amp; Vendor ID</a></strong></td><td>The Submit for Review button on a vendor needs Procurement Onboarding set to Yes and a valid Vendor ID (VID). A request sent with the onboarding form needs neither.</td><td>Procurement, Stakeholders</td></tr>
        <tr><td><strong><a href="#ai-review">AI Review for vendors</a></strong></td><td>A dedicated review status for vendors whose services use AI, plus a "Force AI Review" action.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#procurement-cyber-status">Procurement Cyber Status</a></strong></td><td>A live page showing vendors in review, with a running history of updates the cyber team shares with procurement, plus a weekly email digest.</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-grip">Grip Shadow SaaS integration</a></strong></td><td>Automatically discover SaaS apps used across your organization and pull them into the Shadow SaaS list.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#posture-management-role">Posture Management Role (Grip)</a></strong></td><td>Give a user Shadow SaaS Posture Management and ITDR for chosen connected SaaS tenants only, with waiver requests that an administrator approves.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#shadow-saas-hero">Hero Shadow SaaS integration</a></strong></td><td>An alternative Shadow SaaS provider: discover vendors and security issues from HERO Security and feed them into the same Shadow SaaS list. Grip and Hero are mutually exclusive &mdash; use one or the other.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#zscaler">Zscaler blocking</a></strong></td><td>Block an unsanctioned app's web domain directly in Zscaler with one click.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-updates">In-app updates</a></strong></td><td>Check your registry for a newer version from inside the Admin Portal and see the upgrade steps.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#question-types">Phone &amp; VAT question types</a></strong></td><td>New assessment/onboarding field types: a phone number with a country-code &amp; flag picker (auto-formatted), and an EU VAT number with double entry and free live validation against the official EU VIES service.</td><td>Everyone</td></tr>
        <tr><td><strong><a href="#question-types">Vendor data &amp; search improvements</a></strong></td><td>Store a VAT number on each vendor (shown on the vendor page with an &quot;Add VAT&quot; shortcut), find vendors by VAT number in the quick search, and a clearer Procurement-Onboarding scoring banner.</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-backup">Large database backups</a></strong></td><td>Backup and restore now support multi-gigabyte databases and very large records without timing out.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#assessment-forms">Assessment forms &amp; AI Auto-Fill</a></strong></td><td>Download an assessment as a fillable PDF or Excel workbook, import a completed file back, and &mdash; with an AI provider &mdash; auto-fill answers from the vendor's current certificates.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#tprm-action-plan">Vendor Action Plan</a></strong></td><td>Schedule follow-up actions against a vendor (contact, send assessment, force annual review) with due dates, owners, email alerts, and status notes.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#custom-onboarding">Custom onboarding fields &amp; Custom Data</a></strong></td><td>Capture extra, org-specific fields on a vendor with per-role visibility, edit them on the Custom Data tab, and read them in the CSV export and API.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#breach-alerts">Breach / Cyber Alerts</a></strong></td><td>A supply-chain breach feed (including Grip incidents) with an affected-users drill-down and bulk acknowledge / false-positive / delete.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#admin-acl-groups">Custom access-control groups</a></strong></td><td>Create your own ACL groups, clone permissions from an existing group, and set Read vs Read/Write per module. The shipped groups are protected.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-templates">Assessment Template Builder</a></strong></td><td>New question types (multi-select, phone, VAT), template-driven certificate instructions, per-role field gating, and deactivated templates hidden by default.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Customizable risk scoring</a></strong></td><td>Rename risk bands, adjust score thresholds, pick custom colors, and relabel all five likelihood levels, five impact levels, and seven risk categories to match your approved risk matrix.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">Configurable maturity models (SSE-CMM / CMMI)</a></strong></td><td>Choose a 4-level or 5-level maturity scale, rename each level, and apply a one-click SSE-CMM preset. The default 4-level scale is completely unchanged when the feature is off.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#workflow-rules">Workflow Rules</a></strong></td><td>Create follow-up assessments automatically when a vendor is approved or completes an assessment, always or only for a given answer.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#alternate-stakeholders">Alternate Stakeholders</a></strong></td><td>Assign a backup stakeholder to a vendor. The alternate has the same view and task access as the primary, but cannot reassign stakeholders, hand off the vendor, or manage other alternates.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#dashboard-modules">Dashboard module selection</a></strong></td><td>Customize which tiles appear on your dashboard (up to 10). Changes are per-user.</td><td>All Users</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Shadow SaaS requests</a></strong></td><td>Email the people who use an unapproved app and let them say how they use it, then approve, onboard or deny it.</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#assessment-respondent">Assessment respondent</a></strong></td><td>Set a default questionnaire recipient per vendor on the Custom Data tab.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">Send assessment to stakeholder</a></strong></td><td>Optionally send the stakeholder and alternates a copy of the assessment email.</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#admin-ai-costs">AI cost estimator</a></strong></td><td>Per-platform cost rates and a monthly spend limit that pauses AI features when reached.</td><td>Admins</td></tr>
        <tr><td><strong><a href="#shadow-saas-privacy-alerts">Shadow SaaS privacy alerts</a></strong></td><td>Email alerts when an app's AI-assessed privacy risk rating rises.</td><td>Admins</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>How do I know which version I'm on?</strong> Administrators can go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Version</span> to see the installed version. This guide describes <strong>v3.1.0</strong>. See <a href="#admin-updates">Updating the Platform</a>.
    </div>
</div>

<div class="doc-section" id="language">
    <h2>Changing Your Language</h2>
    <p>The platform interface can be displayed in <strong>8 languages</strong>. Every person chooses their own language &mdash; changing it only affects <em>your</em> screen, not anyone else's. Your choice is remembered every time you log in.</p>

    <h3>Languages available</h3>
    <table class="doc-table">
        <tr><th>Language</th><th>Shown in the menu as</th></tr>
        <tr><td>English</td><td>English</td></tr>
        <tr><td>Spanish</td><td>Espa&ntilde;ol (Spanish)</td></tr>
        <tr><td>Italian</td><td>Italiano (Italian)</td></tr>
        <tr><td>Ukrainian</td><td>&#1059;&#1082;&#1088;&#1072;&#1111;&#1085;&#1089;&#1100;&#1082;&#1072; (Ukrainian)</td></tr>
        <tr><td>Chinese (Simplified)</td><td>&#20013;&#25991; (&#31616;&#20307;), Chinese (Simplified)</td></tr>
        <tr><td>Hindi</td><td>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368; (Hindi)</td></tr>
        <tr><td>French</td><td>Fran&ccedil;ais (French)</td></tr>
        <tr><td>Portuguese</td><td>Portugu&ecirc;s (Portuguese)</td></tr>
    </table>
    <p class="callout callout-info" style="margin-top:0;"><strong>Only the languages your administrator has turned on will appear in your list.</strong> English is always available and cannot be turned off.</p>

    <h3>How to change your language (step by step)</h3>
    <ol class="steps">
        <li>Click <span class="menu-label">Profile</span> in the top-right corner of any page.</li>
        <li>On the Profile page, scroll down to the <span class="field-label">Language Preference</span> card.</li>
        <li>Click the <span class="field-label">Language</span> drop-down and choose your language. To go back to the language your administrator set for everyone, choose <strong>System default</strong>.</li>
        <li>Click <span class="btn-label">Update Language</span>. The page reloads and the menus, buttons, and labels now appear in your chosen language.</li>
    </ol>
    <figure class="doc-figure narrow">
        <img src="app/docs/profile-language-card.png" alt="Language Preference card on the Profile page" loading="lazy">
        <figcaption><strong>Profile &rarr; Language Preference.</strong> Pick a language and click <strong>Update Language</strong>. Choosing <em>System default</em> removes your personal preference.</figcaption>
    </figure>

    <h3>For administrators: choosing which languages are available</h3>
    <p>Administrators decide the <strong>default language</strong> (used for brand-new users and for the sign-in page before anyone logs in) and which languages everyone is allowed to pick.</p>
    <ol class="steps">
        <li>Go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span>.</li>
        <li>Find the <span class="field-label">Default Language</span> drop-down and choose the organization-wide default.</li>
        <li>Under <span class="field-label">Enabled Languages</span>, tick the languages you want to make available. (English is always ticked and cannot be disabled.)</li>
        <li>Click <span class="btn-label">Save Configuration</span>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-general-language.png" alt="Default Language and Enabled Languages settings in Admin General" loading="lazy">
        <figcaption><strong>Admin &rarr; General.</strong> Set the <strong>Default Language</strong> and tick the <strong>Enabled Languages</strong> users may choose from.</figcaption>
    </figure>

    <div class="callout callout-warning">
        <strong>Good to know:</strong> The interface is translated wherever a translation exists for your language; a string that has not been translated yet falls back to English, so you may still see the occasional English label. Content that you or your vendors type (vendor names, notes, uploaded file names, free-text answers) is always shown exactly as entered. Vendor assessment <em>questions</em> can be translated automatically for display when an AI provider is configured (see <a href="#admin-ai">AI Integration</a>); without one they stay in the language they were written in. Stored answer values always remain in English so that scoring and reports stay consistent across languages.
    </div>
</div>

<div class="doc-section" id="dashboard-modules">
    <h2>Your Profile: Dashboard Modules and Appearance</h2>
    <p>Open <span class="menu-label">Profile</span> at the bottom of the sidebar or in the top bar. What you change there affects only your own account.</p>
    <h3>Dashboard modules</h3>
    <p>On the <span class="field-label">Dashboard Modules</span> card, tick up to 10 modules for your dashboard and click <span class="btn-label">Save Modules</span>. Only modules you have access to are listed:</p>
    <ul>
        <li>FAIR Risk Analysis, SRS Scoring</li>
        <li>Vendor Onboarding, Vendor Assessments, Annual Reviews, Contracts, Cyber To-Do</li>
        <li>GRC Compliance</li>
        <li>Posture Management (only when Grip is connected)</li>
        <li>System Administration (administrators)</li>
    </ul>
    <h3>Light or dark</h3>
    <p>On the <span class="field-label">Appearance</span> card choose <span class="field-label">Match system</span> (the default, follows your device), <span class="field-label">Light</span> or <span class="field-label">Dark</span>, and click <span class="btn-label">Save appearance</span>.</p>
    <h3>Profile picture</h3>
    <p>On the <span class="field-label">Profile picture</span> card you can add a JPEG, PNG or WebP picture of up to 10 MB. It is cut to a small square, details hidden in the photo such as the place are removed, and people who are signed in see it as a circle beside your name. You can remove it at any time.</p>
</div>


<!-- ================================================================
     PHONE & VAT QUESTION TYPES + VENDOR DATA IMPROVEMENTS
     ================================================================ -->
<div class="doc-section" id="question-types">
    <h2>Phone &amp; VAT Question Types</h2>
    <p>The <strong>Template Builder</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Template Builder</span>) has two question types that capture contact and tax details in a clean, consistent format. They can be used on any assessment or onboarding template, and like other questions they can be mapped to a vendor field so the answer flows onto the vendor record.</p>

    <h3>Phone</h3>
    <p>The <strong>Phone</strong> type shows a country selector with a flag and dialing code next to the number box. The United States is listed first; every other country follows in alphabetical order. Whatever format the person types &mdash; <code>314-444-5544</code>, <code>(314)&nbsp;444-5544</code> or <code>3144445544</code> &mdash; the number is stored in one uniform international format (for example, picking the US flag and typing <code>3144445544</code> stores <code>+13144445544</code>). The default Vendor Onboarding Request form now uses this type for the primary contact's phone number, and the assessment <strong>attestation</strong> phone field uses it too.</p>

    <h3>VAT (EU VAT number)</h3>
    <p>The <strong>VAT</strong> type is for European VAT numbers. To guard against typos it must be <strong>entered twice</strong>, and the two entries must match before it is saved. The number is stored in a consistent form (uppercase, no spaces or punctuation &mdash; for example <code>DE123456789</code>).</p>
    <ul>
        <li><strong>Free live validation.</strong> When you finish typing, the platform checks the number against the official <strong>EU VIES</strong> service (the European Commission's VAT Information Exchange System). VIES is free, needs no account, and reflects each member state's live registry.</li>
        <li><strong>Advisory, never blocking.</strong> If VIES cannot confirm the number, it is still saved &mdash; a notice simply asks you to double-check it. If VIES is momentarily slow or a country's registry is temporarily unavailable, the number is saved and you are told to verify it later.</li>
        <li><strong>Details on demand.</strong> When VIES confirms a number, an information (&#9432;) button appears next to it. Clicking it opens a panel showing the registered company name and address returned by VIES.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Mapping VAT to the vendor record.</strong> A dedicated <code>vat_number</code> field is available, so a VAT question mapped to it stores the value on the vendor. When you choose the VAT question type in the Template Builder, this mapping is selected for you automatically.
    </div>

    <h3>VAT on the vendor page</h3>
    <p>The vendor's VAT number is shown in the <strong>Vendor Information</strong> card on the vendor's page (titled Vendor Dashboard). If no VAT is on file, an <strong>&ldquo;+ Add VAT&rdquo;</strong> button appears that jumps straight into edit mode with the VAT field focused.</p>

    <h3>Finding vendors by VAT number</h3>
    <p>The <strong>quick search</strong> box in the top-right of the platform now also matches on VAT number, alongside vendor name, domain, and stakeholder. Direct matches on a vendor's own name, domain, or VAT number are always shown first.</p>

    <h2>Procurement Onboarding scoring banner</h2>
    <p>When a vendor's <strong>Procurement Onboarding</strong> status is set to <strong>No</strong>, a banner now makes clear that <em>automated vendor scoring is disabled until the vendor completes Procurement Onboarding</em>. It appears both on the vendor's page and beneath the matching assessment question, and updates immediately as the answer changes.</p>

    <h2>Submitting an assessment: required fields checked first</h2>
    <p>When a vendor clicks <strong>Submit</strong> on an assessment, the platform now checks that every required question is answered <em>before</em> asking for the submitter's attestation details. Previously a missing answer was only reported after the attestation was filled in, forcing it to be re-entered.</p>
</div>


<!-- ================================================================
     GRC MODULE - COMPREHENSIVE DOCUMENTATION
     ================================================================ -->
<div class="doc-section" id="grc-overview">
    <h2>GRC Module: What is Governance, Risk &amp; Compliance?</h2>
    <p><strong>GRC</strong> stands for <strong>Governance, Risk, and Compliance</strong>. It is the practice of ensuring your organization meets regulatory requirements, follows security best practices, manages risks, and can prove compliance to auditors and regulators.</p>

    <p>The GRC module helps you:</p>
    <ul>
        <li><strong>Assess your security maturity</strong> using a single unified questionnaire that maps to multiple compliance frameworks simultaneously</li>
        <li><strong>Track compliance</strong> against SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, and more</li>
        <li><strong>Manage internal controls</strong> &mdash; document the security measures your organization has implemented</li>
        <li><strong>Collect and store evidence</strong> &mdash; upload screenshots, configuration exports, policy documents, and certificates that prove compliance</li>
        <li><strong>Manage policies</strong> &mdash; create, version, approve, and publish organizational security policies</li>
        <li><strong>Run audits</strong> &mdash; plan audits, record findings, assign remediation, and track closure</li>
        <li><strong>Track risks</strong> &mdash; maintain a risk register with likelihood/impact scoring and treatment plans</li>
        <li><strong>Monitor continuously</strong> &mdash; set up automated checks that verify compliance controls on a schedule</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Important Concept &mdash; Unified Questions:</strong> The platform contains <strong>173 unified security questions</strong> organized into <strong>15 security domains</strong> (Governance, Identity &amp; Access Management, Data Security, Network Security, etc.). Each question is pre-mapped to specific requirements in multiple compliance frameworks. When you answer a question once, the answer automatically applies to every framework that question maps to. This eliminates the need to answer the same question separately for SOC 2, ISO 27001, and PCI DSS.
    </div>
</div>


<div class="doc-section" id="grc-getting-started">
    <h2>Getting Started with GRC &mdash; Quick Start Guide</h2>
    <p>If you are brand new to the GRC module, follow these steps in order. By the end, you will have a completed compliance assessment with scores across all frameworks.</p>

    <div class="callout callout-info">
        <strong>Prerequisites:</strong><br>
        &bull; You must be logged in as a user in the <strong>Administrator</strong> or <strong>Cyber GRC</strong> group<br>
        &bull; You must be able to see <span class="menu-label">GRC Module</span> in the left sidebar<br>
        &bull; If you do not see it, ask your administrator to assign you to the Cyber GRC group (Admin &rarr; Users &rarr; click the Groups button next to your name &rarr; check "Cyber GRC" &rarr; Save Assignments)
    </div>

    <p>The recommended workflow is:</p>
    <ol>
        <li><strong>Create an Assessment</strong> &mdash; This defines the scope and purpose of your compliance review</li>
        <li><strong>Answer the Questions</strong> &mdash; Work through the 173 unified questions, rating your maturity level for each</li>
        <li><strong>Upload Evidence</strong> &mdash; Attach documents, screenshots, and files that prove your answers</li>
        <li><strong>View Your Scores</strong> &mdash; Check your compliance percentages on the Frameworks page</li>
        <li><strong>Generate Reports</strong> &mdash; Create detailed per-framework compliance reports for auditors</li>
    </ol>
    <p>Each step is explained in detail below.</p>
</div>


<div class="doc-section" id="grc-step1">
    <h2>Step 1: Create Your First Assessment</h2>
    <p>An <strong>Assessment</strong> is a compliance review of your organization. It represents a point-in-time evaluation where you answer security questions, record maturity ratings, and collect evidence. Think of it as a "compliance snapshot."</p>

    <h3>How to Create a New Assessment</h3>
    <ol class="steps">
        <li>In the left sidebar, click <span class="menu-label">GRC Module</span> to expand it.</li>
        <li>Click the <span class="menu-label">Assessment &amp; Audit</span> section to expand it.</li>
        <li>Click <span class="menu-label">Assessment Questionnaire</span>. This opens the main assessment page.</li>
        <li>At the top of the page, you will see a <span class="btn-label">New Assessment</span> button. Click it.</li>
        <li>A form will appear. Fill in the following fields:
            <ul>
                <li><span class="field-label">Title</span> &mdash; Give your assessment a descriptive name. Example: <code>2026 Annual Security Assessment - ACME Corp</code></li>
                <li><span class="field-label">Description</span> &mdash; Optional. A short note about what this assessment is for.</li><li><span class="field-label">Type</span> &mdash; Select the type of assessment:
                    <ul>
                        <li><strong>Initial</strong> &mdash; Your first-ever assessment (recommended for new users)</li>
                        <li><strong>Periodic</strong> &mdash; A regular recurring assessment (e.g., annual review)</li>
                        <li><strong>Targeted</strong> &mdash; A focused assessment on a specific area</li>
                        <li><strong>Pre-Audit</strong> &mdash; Preparation before a formal audit</li>
                        <li><strong>Certification</strong> &mdash; Assessment for certification purposes (e.g., SOC 2 Type II)</li>
                    </ul>
                </li>
                <li><span class="field-label">Scope</span> &mdash; Select or describe the organizational scope. This defines what part of your organization is being assessed (e.g., "All IT systems" or "Cloud Infrastructure").</li>
                <li><span class="field-label">Lead Auditor</span>: select the person leading this assessment. The dropdown only shows users in the Administrator or Cyber GRC groups. A lead auditor whose account was turned off stays selected until you choose another.</li>
                <li><span class="field-label">Planned Start</span> and <span class="field-label">Planned End</span>: when you plan to begin and to finish.</li>
            </ul>
        </li>
        <li>Click <span class="btn-label">Create Assessment</span>.</li>
        <li>Your new assessment is created in <span class="status-label">Draft</span> status. You can now begin answering questions.</li>
    </ol>

    <div class="example-box">
        <strong>Example:</strong> You are conducting your organization's first annual security review.<br><br>
        &bull; Title: <code>2026 Annual Security Assessment</code><br>
        &bull; Type: <code>Initial</code><br>
        &bull; Scope: <code>All Corporate IT Systems</code><br>
        &bull; Lead Auditor: <code>Jane Smith</code><br>
        &bull; Start Date: <code>March 1, 2026</code><br>
        &bull; End Date: <code>April 30, 2026</code>
    </div>

    <h3>Assessment Statuses</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>Meaning</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>Assessment has been created but work has not started yet. Questions can be answered.</td></tr>
        <tr><td><span class="status-label">In Progress</span></td><td>Active assessment &mdash; team members are answering questions and uploading evidence.</td></tr>
        <tr><td><span class="status-label">Under Review</span></td><td>All questions answered &mdash; a lead auditor or validator is reviewing responses.</td></tr>
        <tr><td><span class="status-label">Completed</span></td><td>Assessment is finished. A completed assessment cannot be deleted.</td></tr>
        <tr><td><span class="status-label">Archived</span></td><td>Historical assessment kept for records. No longer active. Click <span class="btn-label">Unarchive</span> to bring it back with the status it had before.</td></tr>
    </table>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment.png" alt="Assessment list on the Assessment Questionnaire page" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Assessment Questionnaire.</strong> Every assessment is listed with its reference, title, type, status, lead auditor, current CSF score and compliance %, and planned date. Use <span class="btn-label">New Assessment</span> to start one, or <span class="btn-label">Open</span> to continue answering an existing one. The status tabs across the top filter the list.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step2">
    <h2>Step 2: Answer Assessment Questions</h2>
    <p>Once you have created an assessment, you need to answer the 173 unified security questions. Each question belongs to one of 15 security domains.</p>

    <h3>The 15 Security Domains</h3>
    <table class="doc-table">
        <tr><th>Code</th><th>Domain Name</th><th>Questions</th><th>What It Covers</th></tr>
        <tr><td><code>GOV</code></td><td>Governance &amp; Leadership</td><td>12</td><td>Security program leadership, strategy, budget, board reporting</td></tr>
        <tr><td><code>IAM</code></td><td>Identity &amp; Access Management</td><td>14</td><td>User accounts, authentication, access controls, privileged access</td></tr>
        <tr><td><code>DSP</code></td><td>Data Security &amp; Privacy</td><td>12</td><td>Data classification, encryption, privacy, data loss prevention</td></tr>
        <tr><td><code>EPS</code></td><td>Endpoint &amp; Platform Security</td><td>10</td><td>Laptops, servers, mobile devices, patching, EDR</td></tr>
        <tr><td><code>NET</code></td><td>Network Security</td><td>11</td><td>Firewalls, segmentation, VPN, DNS security, Wi-Fi</td></tr>
        <tr><td><code>APS</code></td><td>Application Security</td><td>10</td><td>Secure development, code reviews, API security, WAF</td></tr>
        <tr><td><code>OPS</code></td><td>Security Operations</td><td>12</td><td>SIEM, logging, monitoring, vulnerability scanning, SOC</td></tr>
        <tr><td><code>INC</code></td><td>Incident Management</td><td>10</td><td>Incident response plans, tabletop exercises, breach notification</td></tr>
        <tr><td><code>SCM</code></td><td>Supply Chain &amp; Third Party</td><td>10</td><td>Vendor management, supply chain risk, contracts</td></tr>
        <tr><td><code>PHY</code></td><td>Physical &amp; Environmental</td><td>8</td><td>Data centers, badge access, CCTV, environmental controls</td></tr>
        <tr><td><code>HRS</code></td><td>Human Resources Security</td><td>10</td><td>Background checks, security training, termination procedures</td></tr>
        <tr><td><code>BCP</code></td><td>Business Continuity</td><td>10</td><td>Backup, disaster recovery, BCP testing, RTO/RPO</td></tr>
        <tr><td><code>CRY</code></td><td>Cryptography &amp; Key Management</td><td>8</td><td>Encryption standards, key rotation, certificate management</td></tr>
        <tr><td><code>CMP</code></td><td>Compliance &amp; Assurance</td><td>9</td><td>Regulatory compliance, internal audit, external audit readiness</td></tr>
        <tr><td><code>AIG</code></td><td>AI Governance &amp; Trustworthiness</td><td>27</td><td>AI policies and inventory, AI risk management, fairness, transparency, AI from third parties</td></tr>
    </table>

    <h3>How to Answer Questions</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Assessment Questionnaire</span>.</li>
        <li>Find your assessment in the list and click <span class="btn-label">Open</span>.</li>
        <li>You will see the 15 security domains listed as a row of tabs (GOV, IAM, DSP, and so on). Click a tab to see that domain's questions, or <strong>All Domains</strong> to see every question.</li>
        <li>For each question, you need to provide two pieces of information:
            <ul>
                <li><span class="field-label">Maturity Rating</span> &mdash; How mature is your organization's implementation of this control? The scale is 1&ndash;4 by default, or 1&ndash;5 when a custom maturity model is configured (see <a href="#admin-risk-scoring">Configurable Maturity Models</a>). Default level labels:
                    <ul>
                        <li><strong>1 &mdash; Initial:</strong> No formal process. Done inconsistently or not at all.</li>
                        <li><strong>2 &mdash; Developing:</strong> Some processes exist but are not consistently followed. Partially documented.</li>
                        <li><strong>3 &mdash; Defined:</strong> Formal, documented processes are in place and consistently followed.</li>
                        <li><strong>4 &mdash; Managed:</strong> Processes are measured, monitored, and continuously improved.</li>
                    </ul>
                </li>
                <li><span class="field-label">Conformity Status</span> &mdash; Your compliance status for this question:
                    <ul>
                        <li><strong>Conforming</strong> &mdash; Fully implemented and meets the requirement</li>
                        <li><strong>Partial</strong> &mdash; Partially implemented; some gaps remain</li>
                        <li><strong>Non-Conforming</strong> &mdash; Not implemented or does not meet the requirement</li>
                        <li><strong>Not Applicable</strong> &mdash; This question does not apply to your organization</li>
                    </ul>
                </li>
            </ul>
        </li>
        <li>Optionally, add <span class="field-label">Notes</span> to explain your answer. This is highly recommended &mdash; auditors will want to see your reasoning.</li>
        <li>Your responses <strong>auto-save</strong> as you work. You do not need to click a save button. If you change an answer that was already validated, it goes back to Pending so it can be checked again.</li>
        <li>Continue answering questions across all 15 domains. You do not need to complete everything in one session &mdash; come back anytime to resume.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Tip &mdash; Maturity drives Conformity:</strong> When you set a maturity rating, the system can automatically derive the conformity status: Maturity 3-4 = Conforming, Maturity 2 = Partial, Maturity 1 = Non-Conforming. You can override this if needed.
    </div>

    <div class="callout callout-warning">
        <strong>Important:</strong> Each question you answer maps to requirements across multiple frameworks. For example, answering a question about "Multi-Factor Authentication" (in the IAM domain) simultaneously updates your compliance scores for SOC 2, ISO 27001, PCI DSS, NIST CSF, and CMMC. You never need to answer the same concept twice.
    </div>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment-questions.png" alt="Answering questions in the assessment questionnaire" loading="lazy">
        <figcaption><strong>Answering the questionnaire.</strong> The header tracks <em>Progress</em>, live <em>CSF Maturity</em>, and <em>Compliance</em> as you work. The domain tabs (GOV, IAM, DSP, &hellip;) each show that domain's current score; click one to jump to its questions. For each question you set a <strong>Maturity</strong> rating (1&ndash;4 by default, or 1&ndash;5 with a configured custom scale) and a <strong>Conformity</strong> status -- answers auto-save. Use <span class="btn-label">Show Unanswered Questions</span> to find what is left.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step3">
    <h2>Step 3: Upload Evidence</h2>
    <p>Evidence proves that your answers are accurate. Auditors will expect to see evidence for each compliance claim. Evidence can include screenshots, configuration exports, policy documents, audit logs, certificates, and more.</p>

    <h3>How to Upload Evidence During an Assessment</h3>
    <ol class="steps">
        <li>While answering a question in the <span class="menu-label">Assessment Questionnaire</span>, click <span class="btn-label">Notes</span> on that question. The panel that opens has an <strong>Evidence Attachments</strong> section.</li>
        <li>Select a file from your computer. Supported types include PDF, images (PNG, JPG), Word documents, Excel spreadsheets, and text files.</li>
        <li>Click <span class="btn-label">Upload</span>.</li>
        <li>The file name becomes the evidence title, so give the file a clear name before you upload it (e.g., "MFA Configuration Screenshot - Okta Admin Console.png").</li>
        <li>The evidence is automatically linked to the current assessment question.</li>
        <li>You can upload multiple evidence files per question.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Security:</strong> All uploaded evidence files are encrypted (AES-256-CBC) before being stored in the database. When you download evidence, it is decrypted on-the-fly. This ensures sensitive compliance documents are protected at rest.
    </div>

    <h3>Evidence Library</h3>
    <p>You can also manage evidence separately via <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span>. This page shows all evidence across all assessments and controls, with filtering by type, status, and expiry date.</p>
</div>


<div class="doc-section" id="grc-step4">
    <h2>Step 4: View Your Compliance Scores</h2>
    <p>As you answer questions, the platform calculates your compliance percentage for each framework in real-time.</p>

    <h3>Viewing Scores on the Frameworks Page</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>.</li>
        <li>At the top of the page, you will see an <span class="field-label">Assessment</span> dropdown. Select the assessment you want to view scores for. By default, the most recent assessment is selected.</li>
        <li>Below the dropdown, you will see framework cards &mdash; one for each compliance framework that has questions mapped to it. Each card shows:
            <ul>
                <li>A <strong>donut chart</strong> showing <strong>Question Readiness</strong> (e.g., 75%), with the counts it is based on written below it</li>
                <li>The <strong>framework code and name</strong> (e.g., "SOC2 &mdash; SOC 2 Type II")</li>
                <li><strong>Average Maturity</strong> score (if maturity data exists, displayed as e.g., "3.50 / 4.00")</li>
                <li>Metric counts: <strong>Conforming</strong>, <strong>Partial</strong>, <strong>Non-Conforming</strong>, and <strong>Mapped Questions</strong></li>
            </ul>
        </li>
        <li>Click on any framework card to open the detailed <strong>Compliance Report</strong> for that framework.</li>
    </ol>

    <h3>Compliance Percentage Calculation</h3>
    <p>The compliance percentage is calculated as:</p>
    <div class="example-box">
        <strong>Formula:</strong> <code>(Conforming + Partial &times; 0.5) &divide; Applicable Mapped Answers &times; 100</code><br><br>
        &bull; <strong>Conforming</strong> answers count as 100% complete<br>
        &bull; <strong>Partial</strong> answers count as 50% complete<br>
        &bull; <strong>Not Applicable</strong> answers are excluded from the calculation<br>
        &bull; <strong>Non-Conforming</strong> and <strong>Not Assessed</strong> answers count as 0%
    </div><p>The framework card counts each question answer that maps to the framework. The Compliance Report scores each requirement, so its percentage can be different from the card.</p>

    <h3>Currently Supported Frameworks</h3>
    <table class="doc-table">
        <tr><th>Framework</th><th>Version</th><th>Mapped Questions</th></tr>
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
    <h2>Step 5: Generate a Framework Compliance Report</h2>
    <p>Once you have answered questions, you can generate a detailed compliance report for any framework. This report is suitable for sharing with auditors, regulators, or management.</p>

    <h3>How to Generate a Report</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>.</li>
        <li>Select your assessment from the <span class="field-label">Assessment</span> dropdown at the top.</li>
        <li>Click on the framework card you want to report on (e.g., "SOC2 &mdash; SOC 2 Type II").</li>
        <li>The <strong>Framework Compliance Report</strong> page opens, showing:
            <ul>
                <li><strong>Report Header</strong> &mdash; Framework name, assessment title, type, status, scope, lead auditor, dates, and <strong>Requirement Coverage</strong>, with the counts it is based on and how many requirements have no mapped question</li>
                <li><strong>Summary Statistics</strong> &mdash; Clickable cards showing Total Requirements, Conforming, Partial, Non-Conforming, Not Assessed, and N/A counts</li>
                <li><strong>Requirement Cards</strong> &mdash; One card per framework requirement, showing the requirement reference, title, status badge, and all mapped questions with their responses</li>
            </ul>
        </li>
        <li>To <strong>filter requirements by status</strong>, click any of the summary statistic cards at the top. For example, click <strong>Non-Conforming</strong> to show only requirements that are non-conforming. Click it again (or click "Total Requirements") to show all.</li>
        <li>To <strong>print the report</strong>, click the <span class="btn-label">Print Report</span> button at the top. Your browser's print dialog will open. You can print to paper or select "Save as PDF" to create a PDF file.</li>
    </ol>

    <h3>What Each Requirement Card Shows</h3>
    <p>For each requirement in the report, you will see:</p>
    <ul>
        <li><strong>Requirement Reference</strong> &mdash; The official reference number (e.g., "CC6.1" for SOC 2)</li>
        <li><strong>Requirement Title</strong> &mdash; What the requirement says</li>
        <li><strong>Status Badge</strong> &mdash; Color-coded: green (Conforming), amber (Partial), red (Non-Conforming), gray (Not Assessed / N/A)</li>
        <li><strong>Mapped Questions</strong> &mdash; Each question that maps to this requirement, showing:
            <ul>
                <li>Question reference and text</li>
                <li>Maturity rating (1-4) with a visual bar</li>
                <li>Conformity status</li>
                <li>Validation status (Pending, Validated, Rejected, Needs Review)</li>
                <li>Assessor name and date</li>
                <li>Mapping strength (Exact, Strong, Partial, Related)</li>
                <li>Assessor notes</li>
                <li>Validation notes</li>
                <li>Evidence attachments (with download links)</li>
            </ul>
        </li>
    </ul>
</div>


<div class="doc-section" id="grc-fairscore">
    <h2>CSF Maturity Score Dashboard</h2>
    <p>The <strong>CSF Maturity Score</strong> page provides a visual dashboard showing your organization's maturity across all 15 security domains, aligned to the NIST Cybersecurity Framework.</p>

    <h3>How to Access</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">CSF Maturity Score</span>.</li>
        <li>If you have multiple assessments, select the desired one from the dropdown.</li>
        <li>The page shows:
            <ul>
                <li><strong>Overall CSF Maturity Score</strong> &mdash; A weighted average maturity score across all domains</li>
                <li><strong>Radar Chart</strong> &mdash; A visual spider/radar chart plotting your scores across all 15 domains</li>
                <li><strong>Domain Score Cards</strong> &mdash; Individual cards for each domain showing average maturity, questions answered, and conformity breakdown</li>
                <li><strong>Framework Question Readiness</strong> &mdash; Horizontal bars showing, for each framework, how many mapped questions are met</li>
                <li><strong>Risk Heatmap</strong> &mdash; Active risks by likelihood and impact, with a link to the full Risk Register</li><li><strong>Gap Analysis, Top Findings</strong> &mdash; A table of the questions answered Partial or Non-Conforming and the framework requirements each one affects</li>
            </ul>
        </li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grc-fairscore.png" alt="CSF Maturity Score dashboard with radar chart" loading="lazy">
        <figcaption><strong>GRC Module &rarr; CSF Maturity Score.</strong> The four headline tiles -- <em>CSF Maturity Score</em> (scale reflects your configured maturity model; default 1&ndash;4), <em>Compliance Rate</em>, <em>Questions Answered</em>, and <em>Gaps Found</em> -- summarize your posture at a glance. The <strong>Security Domain Maturity Radar</strong> plots all 15 domains, and the list on the right gives each domain's exact average score. Pick the assessment you want from the dropdown at the top.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-gaps">
    <h2>Gap Analysis</h2>
    <p>The <strong>Gap Analysis</strong> page pulls together every weakness found during an assessment &mdash; every question answered <strong>Non-Conforming</strong> or <strong>Partial</strong> &mdash; into one prioritized worklist. It answers the question "where are we falling short, and what does each shortfall affect?"</p>

    <h3>How to Access</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Gaps</span>.</li>
        <li>Select the assessment you want to analyze from the <span class="field-label">Assessment</span> dropdown.</li>
    </ol>

    <h3>What the Page Shows</h3>
    <p>Four summary tiles at the top count your <strong>Total Gaps</strong>, <strong>Non-Conforming</strong>, <strong>Partial</strong>, and gaps <strong>With Linked Risk</strong>. Below them, each gap is listed as a row with:</p>
    <ul>
        <li><strong>Severity</strong> &mdash; a badge: <em>Non-Conforming</em> (red) or <em>Partial</em> (amber).</li>
        <li><strong>Domain</strong> and <strong>Ref</strong> &mdash; the security domain and the exact question reference (e.g., <code>GOV-08</code>).</li>
        <li><strong>Finding</strong> &mdash; the question text describing what is missing.</li>
        <li><strong>Framework Impact</strong> &mdash; badges for every framework requirement this gap affects, so you can see at a glance whether a single fix improves SOC 2, ISO 27001, PCI DSS, and more at once.</li>
        <li><strong>Risk</strong> &mdash; whether a risk has been logged for this gap, and a <span class="btn-label">View</span> action to open the full detail.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/grc-gaps.png" alt="Gap Analysis page listing non-conforming and partial findings" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Gaps.</strong> Every non-conforming or partial response becomes a gap. The <strong>Framework Impact</strong> column shows which requirements across each framework the gap touches &mdash; closing one gap can lift several frameworks at once.</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-frameworks">
    <h2>Frameworks Page</h2>
    <p>The <strong>Frameworks</strong> page is your central hub for viewing compliance status across all supported frameworks. It shows assessment-driven compliance data.</p>

    <h3>How to Use</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>.</li>
        <li>Select an assessment from the <span class="field-label">Assessment</span> dropdown. The page defaults to your most recent assessment.</li>
        <li>The page displays framework cards in a grid. Only frameworks with mapped questions appear. Each card shows <strong>Question Readiness</strong> (the percentage of mapped questions that are met), maturity score, and metric counts.</li>
        <li>Click a framework card to open the detailed compliance report.</li>
    </ol>

    <figure class="doc-figure">
        <img src="app/docs/grc-frameworks.png" alt="Compliance Frameworks page with per-framework compliance cards" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Frameworks.</strong> The top tiles count your frameworks, average readiness, total requirements, and how many <em>need attention</em>. Each card shows a framework's compliance donut, its average maturity, and the Conforming / Partial / Non-Conforming / Mapped Questions breakdown. Click any card to open that framework's full compliance report. The percentage on a card is its question readiness: how many mapped questions are met. The report counts requirements instead, so the two figures differ.</figcaption>
    </figure>

    <h3>Framework Requirement Tree</h3>
    <p>Each framework also has a requirement list. To open it, open a framework's compliance report and click <span class="btn-label">Back to Framework</span>. (If you have no assessments yet, clicking a framework card opens this list too.) The list shows every requirement in the framework with its reference, title, description, and the controls mapped to it. Administrators and Cyber GRC users can add and edit requirements here.</p>
</div>


<div class="doc-section" id="grc-controls">
    <h2>Internal Controls</h2>
    <p><strong>Internal Controls</strong> are the specific security measures your organization has implemented. Examples: "Multi-Factor Authentication on all systems," "Daily encrypted backups," "Annual penetration testing."</p>

    <h3>How to Create a Control</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Internal Controls</span>.</li>
        <li>Click <span class="btn-label">+ New Control</span>.</li>
        <li>Fill in the fields:
            <ul>
                <li><span class="field-label">Title</span>: a short name (for example "MFA for all user accounts")</li>
                <li><span class="field-label">Description</span>: what this control does</li>
                <li><span class="field-label">Type</span>: Preventive, Detective, Corrective, or Directive</li>
                <li><span class="field-label">Category</span>: Technical, Administrative, or Physical</li>
                <li><span class="field-label">Status</span>: Planned, In Progress, Implemented, or Not Applicable</li>
                <li><span class="field-label">Owner</span>: the person responsible (Administrator and Cyber GRC members)</li>
                <li><span class="field-label">Frequency</span>: how often the control runs (Continuous, Daily, Weekly, Monthly, Quarterly, Annually, or Ad hoc)</li>
                <li><span class="field-label">Risk Level</span>: Low, Medium, High, or Critical</li>
            </ul>
        </li>
        <li>Click <span class="btn-label">Create Control</span>.</li>
        <li>Open the control and use <span class="btn-label">Add Mapping</span> to link the framework requirements it satisfies, with full or partial coverage. One control can cover requirements in several frameworks.</li>
    </ol>

    <div class="callout callout-success">
        <strong>Key Benefit &mdash; Cross-Framework Mapping:</strong> A single control like "MFA" can satisfy requirements in SOC 2 (CC6.1), ISO 27001 (A.8.5), PCI DSS (8.4.2), and NIST CSF (PR.AC-7) simultaneously. Map it once and it covers all frameworks.
    </div>
</div>


<div class="doc-section" id="grc-crosswalk">
    <h2>Framework Crosswalk</h2>
    <p>The <strong>Framework Crosswalk</strong> shows how compliance with one framework automatically provides coverage for another. For example, if you are SOC 2 compliant, how much of ISO 27001 do you already cover?</p>

    <h3>How to Use</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Framework Crosswalk</span>.</li>
        <li>Select a <span class="field-label">Source Framework</span> (the framework you have already completed, e.g., "SOC 2").</li>
        <li>Select a <span class="field-label">Target Framework</span> (the framework you want to compare against, e.g., "ISO 27001").</li>
        <li>Click <span class="btn-label">Generate Crosswalk</span>. The page shows which target requirements are covered by your source controls, and which have gaps.</li>
    </ol>
</div>


<div class="doc-section" id="grc-evidence">
    <h2>Evidence Library</h2>
    <p>The <strong>Evidence Library</strong> is a centralized repository for all compliance evidence across your organization.</p>

    <h3>How to Upload Evidence</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span>.</li>
        <li>Click <span class="btn-label">+ Upload Evidence</span>.</li>
        <li>Fill in <span class="field-label">Title</span>, <span class="field-label">Evidence Type</span> (screenshot, document, certificate, configuration, report, etc.), <span class="field-label">Description</span> and, if it expires, <span class="field-label">Valid Until (optional)</span>.</li>
        <li>Select the file to upload, or enter a link to where the evidence is kept.</li>
        <li>Click <span class="btn-label">Upload Evidence</span>. The file is encrypted and stored securely.</li>
        <li>You can then link this evidence to specific controls or assessment responses.</li>
    </ol>

    <h3>Evidence Statuses</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>Meaning</th></tr>
        <tr><td><strong>Current</strong></td><td>Active, valid evidence</td></tr>
        <tr><td><strong>Expired</strong></td><td>Past its expiry date &mdash; needs to be refreshed</td></tr>
        <tr><td><strong>Superseded</strong></td><td>Replaced by newer evidence</td></tr>
        <tr><td><strong>Expiring Soon</strong></td><td>Valid, but expires within 30 days</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-policies">
    <h2>Policy Management</h2>
    <p>The <strong>Policies</strong> page provides a full policy lifecycle &mdash; from drafting through approval, publishing, and periodic review.</p>

    <h3>How to Create a Policy</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Policy Management</span> &rarr; <span class="menu-label">Policies</span>.</li>
        <li>Click <span class="btn-label">+ New Policy</span>.</li>
        <li>Fill in the title, the category (Security, Privacy, Compliance, Access Control, Incident Response, Business Continuity, HR, IT, Operations or Other) and how many months may pass between reviews.</li>
        <li>Write the policy content. Markdown formatting is supported. The page shows it formatted. The owner is emailed about a review that is due within 30 days or overdue, at most once a week.</li>
        <li>Click <span class="btn-label">Create Policy</span>. The policy starts in <span class="status-label">Draft</span> status.</li>
        <li>When it is ready, move it through <strong>Review</strong> &rarr; <strong>Approved</strong> &rarr; <strong>Published</strong>. Readers can then acknowledge it.</li>
    </ol>

    <h3>Policy Lifecycle</h3>
    <p><span class="status-label">Draft</span> &rarr; <span class="status-label">Review</span> &rarr; <span class="status-label">Approved</span> &rarr; <span class="status-label">Published</span> &rarr; (Periodic Review or <span class="status-label">Retired</span>)</p><p>Policy details (title, category, owner, review frequency) can be changed without a new version. A new frequency moves the next review date.</p>
</div>


<div class="doc-section" id="grc-audits">
    <h2>Audits &amp; Findings</h2>
    <p>The <strong>Audits</strong> page manages the full audit lifecycle &mdash; from planning through fieldwork, findings, remediation, and closure.</p>

    <h3>How to Create an Audit</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Audits</span>.</li>
        <li>Click <span class="btn-label">+ New Audit</span>.</li>
        <li>Fill in the title, the type (Internal, External, Certification, Surveillance, Readiness), <span class="field-label">Framework</span>, <span class="field-label">Lead Auditor</span>, <span class="field-label">Planned Start</span> and <span class="field-label">Planned End</span>.</li>
        <li>Click <span class="btn-label">Create Audit</span>. The audit report opens with template text; <span class="btn-label">Draft with AI</span> writes a draft when an AI platform is set up.</li>
    </ol>

    <h3>Recording Findings</h3>
    <p>Findings are kept inside their audit; there is no separate findings page.</p>
    <ol class="steps">
        <li>Open an audit and click <span class="btn-label">Add Finding</span>.</li>
        <li>Fill in <span class="field-label">Finding Title</span>, <span class="field-label">Severity</span> (Informational, Low, Medium, High, Critical), <span class="field-label">Finding Type</span> (Nonconformity, Observation, Opportunity, Strength) and <span class="field-label">Description</span>.</li>
        <li>Link the finding to a related requirement or control.</li>
        <li>Under <strong>Remediation Plans</strong>, assign the fix to a person with a target date.</li>
        <li>Track the finding until it is <strong>Verified Closed</strong>, or record it as <strong>Risk Accepted</strong>.</li>
    </ol>

    <h3>Audit Statuses</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>Meaning</th></tr>
        <tr><td><strong>Planning</strong></td><td>Defining scope, objectives, and schedule</td></tr>
        <tr><td><strong>Fieldwork</strong></td><td>Active testing, evidence review, and interviews</td></tr>
        <tr><td><strong>Reporting</strong></td><td>Drafting audit report and documenting findings</td></tr>
        <tr><td><strong>Remediation</strong></td><td>Findings have been reported; team is fixing issues</td></tr>
        <tr><td><strong>Closed</strong></td><td>All findings resolved and audit is complete</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-risks">
    <h2>Risk Register</h2>
    <p>The <strong>Risk Register</strong> tracks organizational risks with likelihood/impact scoring, treatment plans, and links to controls.</p>

    <h3>How to Add a Risk</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Risk Register</span>.</li>
        <li>Click <span class="btn-label">+ New Risk</span>.</li>
        <li>Fill in <span class="field-label">Risk Title</span>, <span class="field-label">Description</span> and <span class="field-label">Category</span> (Strategic, Operational, Financial, Compliance, Reputational, Technology, Third Party).</li>
        <li>Set <span class="field-label">Likelihood</span> (Rare, Unlikely, Possible, Likely, Almost Certain) and <span class="field-label">Impact</span> (Insignificant, Minor, Moderate, Major, Catastrophic).</li>
        <li>The system calculates the <strong>Inherent Risk Score</strong> (Likelihood &times; Impact, on a 1-25 scale).</li>
        <li>Select a <span class="field-label">Treatment</span>: Accept, Mitigate, Transfer, or Avoid.</li>
        <li>Link the internal controls that mitigate the risk, and enter the <strong>Residual Risk Score</strong> that remains. Left empty, it is the same as the inherent score.</li>
    </ol>
</div>


<div class="doc-section" id="grc-monitors">
    <h2>Continuous Monitors</h2>
    <p><strong>Continuous Monitors</strong> are automated checks that verify your security controls on a schedule (hourly, daily, weekly, or monthly).</p>

    <h3>How to Create a Monitor</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Continuous Monitors</span>.</li>
        <li>Click <span class="btn-label">+ New Monitor</span>.</li>
        <li>Fill in the monitor name, the collector (what is checked), how often it runs (Hourly, Daily, Weekly, Monthly), and the collector settings in JSON. Choose the integration it reads from as well: a monitor cannot be saved without one.</li>
        <li>Link the monitor to an internal control.</li>
        <li>Save it. An enabled monitor runs automatically on its schedule; you can disable it at any time.</li>
        <li>View results (Pass, Fail, Error, Warning) and execution history on the monitor detail page. To run a check right away, click <span class="btn-label">Run Now</span> on that page and confirm.</li>
    </ol>
</div>


<div class="doc-section" id="grc-tasks">
    <h2>Task Inbox</h2>
    <p>The <strong>Task Inbox</strong> shows all GRC tasks assigned to you across all assessments. Tasks are created during assessments to delegate work like evidence collection, remediation, reviews, or documentation. Administrators and the GRC team can cancel a task and reopen it later.</p>

    <h3>How to Use</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Task Inbox</span>.</li>
        <li>You will see a list of tasks assigned to you. Each task shows: title, type (Evidence Request, Remediation, Review, Documentation, Implementation), priority, due date, and status.</li>
        <li>Filter the list by status or priority, and use the <span class="field-label">Assessment</span> name on each task to see where it belongs.</li>
        <li>Click <span class="btn-label">Start Working</span> when you begin a task and <span class="btn-label">Mark Complete</span> when it is done.</li>
    </ol>
</div>


<div class="doc-section" id="grc-dashboard">
    <h2>GRC Dashboard</h2>
    <p>The <strong>GRC Dashboard</strong> is your compliance command center &mdash; a single-page overview of your entire GRC posture.</p>

    <h3>What the Dashboard Shows</h3>
    <ul>
        <li><strong>Framework Compliance Overview</strong> and <strong>Framework Readiness</strong>: compliance percentages for each framework</li>
        <li><strong>Control Implementation Status</strong>: how many controls are implemented and how many are planned</li>
        <li><strong>Current Evidence</strong> and <strong>Evidence Expiring (30d)</strong>: evidence that is valid, and evidence to renew soon</li>
        <li><strong>Open Findings</strong> and <strong>Overdue Remediation</strong>: audit findings still to be fixed</li>
        <li><strong>Policies Due Review</strong>: policies whose review date has come</li>
        <li><strong>Continuous Monitor Health</strong>: pass and fail status of continuous monitors</li>
    </ul>

    <h3>How to Access</h3>
    <p>Navigate to <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">GRC Dashboard</span>.</p>
</div>


<!-- ================================================================
     TPRM MODULE
     ================================================================ -->
<div class="doc-section" id="tprm-overview">
    <h2>TPRM Module: What is Third Party Risk Management?</h2>
    <p>Every company relies on outside vendors &mdash; cloud providers, payroll companies, marketing platforms, IT consultants. Each vendor may have access to your data or systems. <strong>TPRM</strong> helps you answer: "How risky is each vendor, and are they protecting our data?"</p>
    <ul>
        <li>Add and track all your vendors in one place</li>
        <li>Assign a risk tier (Tier 1 = highest risk, Tier 3 = lowest)</li>
        <li>Send security questionnaires (assessments) to vendors</li>
        <li>Automatically score vendors using external security rating services</li>
        <li>Perform quantitative risk analysis (FAIR) to estimate potential financial losses</li>
        <li>Track 4th-party risk (your vendors' vendors)</li>
        <li>Discover unmanaged SaaS applications (Shadow SaaS)</li>
        <li>Check vendors against California privacy law, and keep their contracts, signatures and renewals (<a href="#legal-overview">The Legal Section</a>)</li>
    </ul>
</div>

<div class="doc-section" id="tprm-add-vendor">
    <h2>Adding a New Vendor</h2>
    <ol class="steps">
        <li>In the left sidebar, expand <span class="menu-label">TPRM Module</span>, then expand the <span class="menu-label">Stakeholders</span> section.</li>
        <li>Click <span class="menu-label">New Request</span>. This opens the onboarding form your administrator built. If there is more than one, choose the one that fits.</li>
        <li>Answer the required questions, marked on the form. The most important ones are:
            <ul>
                <li><strong>Legal name</strong> of the company</li>
                <li><strong>Primary domain</strong>, without https:// (for example "acmecloud.com"). The security ratings use it to find the vendor</li>
                <li><strong>Primary contact</strong>: name, email and phone</li>
                <li><strong>Data the vendor will handle</strong>: the number of PII, sensitive PII (SPII) and SOX records</li>
                <li><strong>California Privacy (CCPA)</strong> questions, when the <a href="#legal-ccpa">CCPA module</a> is on</li>
            </ul>
        </li>
        <li>Save the form. The vendor starts in <span class="status-label">Draft</span> status. See <a href="#onboarding-workflow">Vendor Onboarding</a> for submitting it for review.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Vendor Tiers Explained:</strong><br>
        &bull; <strong>Tier 1 - Critical</strong>: a breach could cause real financial harm, or an outage could seriously disrupt the business. Rescored every month.<br>
        &bull; <strong>Tier 2 - Standard</strong>: some financial harm or penalties are possible, but much less. Rescored every 90 days.<br>
        &bull; <strong>Tier 3 - Low Priority</strong>: little or no data and financial risk. Rescored once a year.
    </div>
</div>

<div class="doc-section" id="tprm-lifecycle">
    <h2>Vendor Lifecycle</h2>
    <p>A vendor starts as a request and moves through these statuses:</p>
    <p><span class="status-label">Draft</span> &rarr; <span class="status-label">Submitted</span> &rarr; <span class="status-label">In Review</span>, <span class="status-label">AI Review</span> or <span class="status-label">Evaluation</span> &rarr; <span class="status-label">Approved</span> or <span class="status-label">Rejected</span></p>
    <p>Each status is explained under <a href="#onboarding-workflow">Vendor Onboarding</a>. A vendor you stop using is marked <span class="status-label">Inactive</span>. An approved vendor is reviewed again every 365 days: open <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Annual Reviews</span> &rarr; <span class="menu-label">Vendor Reviews</span> to see which reviews are overdue or due soon, and click <span class="btn-label">Complete Review</span> on a vendor to do one. A certificate on a vendor's Documents tab that expires soon shows up in the Cyber To-Do, and Cyber TPRM users are emailed 30 days before it expires and once it has.</p>
</div>

<div class="doc-section" id="assessment-respondent">
    <h2>Assessment Respondent</h2>
    <p>Each vendor can have a designated <strong>Questionnaire Respondent</strong> -- a specific contact who receives security assessments instead of the main vendor contact.</p>
    <h3>Setting the respondent</h3>
    <p>Open a vendor's <span class="menu-label">Custom Data</span> tab and scroll to the <span class="field-label">Questionnaire Respondent</span> section. Enter a name and email address, then tick <span class="field-label">Use as the default recipient for this vendor's assessments</span> and save.</p>
    <p>When the checkbox is ticked, all future assessments sent to this vendor go to the respondent email. The respondent can be changed at any time; existing in-progress assessments are not affected.</p>
    <div class="callout callout-info">
        <strong>Tip:</strong> Use this when the security questionnaire should go to a specific technical contact (e.g., a CISO or IT manager) rather than the main vendor email address on file.
    </div>
</div>

<div class="doc-section" id="assessment-stakeholder-copy">
    <h2>Send Assessment to Stakeholder</h2>
    <p>When you create or resend an assessment, tick <span class="field-label">Also send to the stakeholder</span> to let the vendor's stakeholder know. Each alternate stakeholder is listed under <span class="field-label">Also send to alternate stakeholders:</span> with a checkbox of their own. Nothing is ticked by default. Resend emails the link again and extends it by 30 days. A completed assessment cannot be resent. To have your team emailed when a vendor submits an assessment, an administrator switches it on under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span> &rarr; <strong>Vendor</strong> and chooses Cyber TPRM, specific addresses, or both. It is off by default.</p>
    <p>Write a note under <span class="field-label">For the Stakeholder</span> and they get their own copy of the email with your note as a banner at the top; the vendor never sees it. The box starts with a standard note; clear it and they are simply copied (CC). The questionnaire itself is still the vendor's to complete.</p>
</div>

<div class="doc-section" id="tprm-assessments">
    <h2>Vendor Assessments</h2>
    <p>Vendor assessments are security questionnaires sent to vendors to evaluate their security posture. <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Assessments</span> &rarr; <span class="menu-label">All Assessments</span> lists them; <span class="menu-label">Pending</span> and <span class="menu-label">In Progress</span> show the ones still open.</p>
    <ol class="steps">
        <li>Open a vendor and go to the <strong>Assessments</strong> tab, then click <span class="btn-label">+ New Assessment</span>. You can also start from the Vendor Assessments page.</li>
        <li>Choose the <span class="field-label">Assessment Type</span> and how long the link stays valid, and check the vendor contact who will receive it.</li>
        <li>Click <span class="btn-label">Create Assessment</span>. The vendor receives an email with a link to the questionnaire.</li>
        <li>Once it is submitted, open it to review the answers. For assessments with gap rules, such as the CCPA questionnaire, answers that do not meet the requirement are listed as gaps.</li>
    </ol>
</div>

<div class="doc-section" id="assessment-forms">
    <h2>Assessment Forms: Download, Fill, Import &amp; AI Auto-Fill</h2>
    <p>Not every vendor wants to answer a questionnaire in the browser. From an individual assessment's page (<span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Assessments</span> &rarr; open an assessment) you can hand the vendor an offline copy, take back a completed file, or let an AI provider pre-fill answers from the vendor's own certificates. The buttons sit in a row near the top of the assessment.</p>

    <h3>Download the assessment as a fillable file</h3>
    <ul>
        <li><span class="btn-label">Download fill-in form (PDF)</span> &mdash; a fillable PDF form. Every question becomes a real form field, so the vendor can type and tick boxes directly in the file.</li>
        <li><span class="btn-label">Download fill-in form (Excel)</span> &mdash; a real <code>.xlsx</code> workbook that can be completed in Excel, Google Sheets, or LibreOffice. Single-choice questions get in-cell dropdowns, and conditional questions gray out automatically when they do not apply.</li>
    </ul>
    <div class="callout callout-info">
        <strong>The fillable PDF now works in any browser, not just Adobe.</strong> Check boxes carry baked-in appearances so they show and toggle in Chrome, Edge, and other built-in PDF viewers (previously they only worked in Adobe Acrobat/Reader). A typed-name field labelled <strong>&ldquo;SIGNATURE (TYPE FULL NAME)&rdquo;</strong> lets anyone sign in any viewer; the Adobe-only digital-signature and date-signed fields stay hidden except in Acrobat/Reader, which can actually use them.
    </div>

    <h3>Import a completed assessment (PDF, Excel, or CSV)</h3>
    <p>When the vendor sends the finished file back, click <span class="btn-label">Import Completed Assessment</span> and upload it. The button is not shown once an assessment is completed or every question is answered. The platform detects the format automatically &mdash; a completed <strong>PDF</strong>, <strong>Excel (.xlsx)</strong>, or <strong>CSV</strong> &mdash; and merges the answers into the assessment's existing responses.</p>
    <div class="callout callout-warning">
        <strong>The file's Reference must match.</strong> Every downloaded file carries a hidden <strong>Reference</strong> (the assessment's ID). If the Reference is missing or belongs to a different assessment, the import is refused and nothing is written &mdash; so answers can never land on the wrong assessment.
    </div>

    <h3>Have a certificate instead?</h3>
    <p>A vendor completing an assessment may be offered a shortcut: if they hold a relevant certification, they can upload it instead of answering every question. The <strong>&ldquo;Do you have a Certificate?&rdquo;</strong> prompt now shows whatever <strong>Certificate Upload Instructions</strong> the template author wrote, so it is no longer limited to ISO 27001 &mdash; a template can invite a SOC 2 Type 2, ISO 27001, or any other certificate. (Template authors set this text in the Template Builder; see <a href="#admin-templates">Assessment Template Builder</a>.)</p>

    <h3>AI Auto-Fill from Certifications</h3>
    <p>If your administrator has configured an <a href="#admin-ai">AI provider</a>, an authorized reviewer can let the AI read the vendor's uploaded certification documents and pre-fill the questionnaire. Click <span class="btn-label">&#9889; Auto-Fill from Certifications</span> on the assessment page.</p>
    <figure class="doc-figure">
        <img src="app/docs/assessment-ai-autofill.png" alt="The Auto-Fill from Certifications button on a vendor assessment" loading="lazy">
        <figcaption><strong>Auto-Fill from Certifications.</strong> With an AI provider configured, the button appears alongside <strong>Download fill-in form (PDF)</strong>, <strong>Download fill-in form (Excel)</strong>, and <strong>Import Completed Assessment</strong>. It reads the vendor's current certification documents and fills in the questions those documents answer.</figcaption>
    </figure>
    <p>When you click it you are reminded: <em>&ldquo;This will analyze the vendor's certification documents and pre-fill unanswered questions. Existing answers will not be changed.&rdquo;</em> The AI then works through the vendor's certificates and reports, for example, <em>&ldquo;Filled 12 of the 30 questions that apply.&rdquo;</em> A few things to know:</p>
    <ul>
        <li><strong>Only current certificates are used.</strong> It reads the vendor's uploaded documents whose type is <em>Certification</em> and that are <strong>active and not expired</strong> (PDF, CSV, Excel and HTML documents; the most recent few). An expired or superseded certificate is ignored.</li>
        <li><strong>A CCPA questionnaire can also read the published policy.</strong> Enter the <em>CCPA policy URL</em> next to the button, or attach a page saved from your browser as HTML, a PDF or a CSV file. Every file is checked for viruses first. Cyber TPRM and Legal can both do this; when Legal runs Auto-Fill, only the page and the attached files are read, not the vendor's certificates. If the website refuses the visit of this server and your AI provider is Anthropic, the provider's own page reader is asked. Answers that the policy only implies are listed for you to check.</li>
        <li><strong>It only fills blanks.</strong> Questions you have already answered are left untouched, and it never overwrites an existing answer.</li>
        <li><strong>It answers only from what the documents actually say.</strong> The AI is instructed not to guess; anything it cannot confidently support from the documents is left unanswered for a person to complete.</li>
        <li><strong>You stay in control.</strong> The filled answers are saved and the page reloads showing them, so you can review and change any answer before the assessment is submitted.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Who can use it, and when it appears.</strong> The button is shown to <strong>Administrators</strong> and <strong>Cyber TPRM</strong> users when an AI provider is enabled and the vendor has at least one current certification document on file. On a questionnaire that asks for the address of the vendor's policy page, such as the CCPA one, the AI can also read that page, so no certificate is needed, and <strong>Legal</strong> users get the button too. It is hidden on completed assessments.
    </div>
</div>

<div class="doc-section" id="tprm-action-plan">
    <h2>Vendor Action Plan</h2>
    <p>The <strong>Action Plan</strong> tab on a vendor's page lets the cyber team schedule follow-up work against that vendor &mdash; contact the vendor, send another assessment, force an annual review &mdash; with a due date, owners, and a running set of status notes. A daily job fires each action when its date arrives and turns it into a tracked to-do.</p>
    <p>Open a vendor from <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Stakeholders</span> &rarr; <span class="menu-label">Vendor Onboarding</span>, then click the <strong>Action Plan</strong> tab. The tab is available to <strong>Administrators</strong> and <strong>Cyber TPRM</strong> users.</p>

    <h3>Scheduling an action</h3>
    <ol class="steps">
        <li>On the <strong>Action Plan</strong> tab, click <span class="btn-label">+ Create Action</span>.</li>
        <li>Choose the <span class="field-label">Action</span>: <strong>Contact Vendor</strong>, <strong>Contact Stakeholder</strong>, <strong>Send Assessment</strong>, or <strong>Force Annual Review</strong>. (If you pick <strong>Send Assessment</strong>, a <span class="field-label">Vendor Assessment</span> picker appears so you can choose which template to send.)</li>
        <li>Set the <span class="field-label">Due Date</span> &mdash; the day the action should fire.</li>
        <li>Under <span class="field-label">Assign to (Cyber TPRM)</span>, tick one or more Cyber TPRM owners. (If there are none, the action falls back to the vendor's stakeholder.)</li>
        <li>Optionally tick <span class="field-label">Email assigned individuals when this action fires</span>, and use <span class="field-label">Notification email addresses</span> to send to specific addresses instead &mdash; comma-separated. Leave it blank to use the assignees' own account emails.</li>
        <li>Write a <span class="field-label">Description</span> (it is carried into the to-do that gets created), then click <span class="btn-label">Create Action</span>.</li>
    </ol>

    <h3>What happens when an action fires</h3>
    <p>Each action fires once, on or after its due date. Firing creates a linked <strong>Cyber To-Do</strong> that deep-links back to this Action Plan tab, carries out the action (for <strong>Send Assessment</strong> it emails the vendor the questionnaire; for <strong>Force Annual Review</strong> it marks the annual review due), and &mdash; if you enabled it &mdash; emails the owners or the addresses you listed.</p>

    <h3>Action statuses</h3>
    <p>An action moves through these statuses:</p>
    <p><span class="status-label">Pending</span> &rarr; <span class="status-label">In Progress</span> (set automatically when it fires) &rarr; <span class="status-label">Completed</span>, or <span class="status-label">Problem</span> if something went wrong when it fired, or <span class="status-label">Cancelled</span> if you cancel it before it fires. You can change the status yourself at any time; the daily job never overwrites a status you have set.</p>

    <h3>Status notes</h3>
    <p>Open an action to add dated <strong>Status Notes</strong> as the work progresses. Type a note and click <span class="btn-label">Add Note</span>. You can edit or delete your own notes; administrators can edit or delete anyone's. Every create, edit, and delete is audit-logged.</p>

    <div class="callout callout-info">
        <strong>The &ldquo;Vendor Remediation Schedule&rdquo; job.</strong> The daily job that fires due actions is called <strong>Vendor Remediation Schedule</strong> and runs every day at <strong>7:00 AM</strong> by default. Administrators can enable, disable, or retime it on the <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span> page. If it has been off, it catches up the next time it runs, firing everything that came due in the meantime.
    </div>
</div>

<div class="doc-section" id="alternate-stakeholders">
    <h2>Alternate Stakeholders</h2>
    <p>An <strong>alternate stakeholder</strong> backs up a vendor's stakeholder, for example during a vacation.</p>

    <h3>What an alternate can do</h3>
    <p>On the vendors they are linked to, an alternate can do what the stakeholder can: see and edit the vendor, work on assessments, notes and cases, and complete the annual review. They get the same reminders. An alternate <strong>cannot</strong>:</p>
    <ul>
        <li>Reassign the vendor to a different stakeholder</li>
        <li>Hand off the vendor in the annual review</li>
        <li>Add or remove alternates</li>
        <li>Open the files on the vendor's Documents tab</li>
    </ul>

    <h3>Assigning an alternate</h3>
    <ol class="steps">
        <li>Open the vendor's page and click <span class="btn-label">Alternates</span>.</li>
        <li>In the <strong>Alternate Stakeholders</strong> window, search for the user by name or email.</li>
        <li>Click <span class="btn-label">Add Alternate</span>. A vendor can have more than one, and you remove them in the same window.</li>
    </ol>

    <h3>Assessment copies for alternates</h3>
    <p>Alternates can get a copy of the assessment email, one checkbox per person. See <a href="#assessment-stakeholder-copy">Send Assessment to Stakeholder</a>.</p>
</div>

<div class="doc-section" id="tprm-srs">
    <h2>SRS Scoring (Security Ratings)</h2>
    <p>SRS Scoring gives each vendor an automated, external security score based on DNS configuration, SSL/TLS, email security (SPF, DKIM, DMARC), open ports, and other technical indicators. Navigate to <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">SRS Scoring</span> to see every vendor's score, search for a CVE, or score a vendor again.</p><p>When a rating source such as UpGuard is switched off, the score it left behind is removed from a vendor the next time that vendor is scored. The past scores are kept for the compliance report.</p><p><strong>How much was checked.</strong> The outside scan shows what share of its checks could be made. A grade needs at least 80% of them, by the weights set under <span class="menu-label">Admin</span>. With less, the vendor shows <em>Not enough evidence</em>: no grade, no green light, and nothing goes into the combined score or a FAIR analysis. This happens when a domain answers for email only. The light is never green while a critical vulnerability is open; check it, or waive it if it does not apply. When a vendor has several domains, the main one must reach the 80%; the card lists the share of each. An administrator can mark other domains as business-critical on the score page: until enough of such a domain could be checked, the light is not green. Email checks count only for a domain that receives email (it has an MX record): there, a missing SPF or DMARC record lowers the score. For any other domain the email area does not apply and is left out.</p>
    <p>An administrator chooses where scores come from under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SRS</span>. One rating source is active at a time: <strong>UpGuard</strong> (the default), <strong>Bitsight</strong>, <strong>SecurityScorecard</strong> or <strong>Black Kite</strong>, each with its own tab and your own account at that company. <strong>Shodan</strong> can be used beside it. Vendors are rescored on a schedule that depends on their tier. Each source has its own scale: when you switch to another one, the current scores are removed and every vendor is scored again by the new source; the dated history keeps the old scores.</p>
</div>

<div class="doc-section" id="tprm-fair">
    <h2>FAIR Analysis</h2>
    <p><strong>FAIR</strong> (Factor Analysis of Information Risk) is a quantitative risk model that estimates the probable financial loss from a security event involving a vendor.</p>
    <p>Navigate to <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">FAIR Analysis</span> to create and view analyses.</p><p>The dashboard shows the expected yearly loss of your active (approved) vendors, on a separate line that of vendors still being evaluated, how each group spreads over the risk levels, and the latest analysis of each vendor. A control note counts only when it plainly says that a control is in place or missing; the result page lists the notes that were counted. If <span class="field-label">Business Impact</span> is left empty, an outage counts as $0. A vendor that holds no records, shares no data and has an impact under $10,000 is held at $1,000 a year. An older result that was held at $1,000 although the vendor holds records says so: open it and submit it again. The figure is a point estimate, not a simulation. The vendor's insurance limit is shown for comparison and changes no loss; the suggested coverage is one major incident or 3 times the yearly loss, whichever is more, rounded up to a usual policy limit. A contract can require another amount. If the dashboard lists analyses to submit again, their figure was saved under an earlier rule. All three record counts are needed to submit; enter 0 only when the vendor holds none. An ISO 27001 certificate lowers the figure only until its expiry date; one without a date does not count until the date is added. Answers come from all completed questionnaires of the vendor, the newest first. Every save is kept: the result page lists the saved versions with their figures. <strong>Assisted Analysis</strong>, when an administrator has switched it on, lets the AI explain the calculated figures and list what to check. It never sets or changes a figure. Administrators, Cyber TPRM and Legal see the company-wide total and everyone's analyses of vendors on file; others see their own. Only the author edits an analysis. To use another grade than the one the vendor's scores give, enter a reason; it is saved with your name and shown on the result page.</p><p>The form asks whether your data is shared with the vendor. The $1,000 yearly limit for a vendor without your data applies only after a clear No. The external rating counts once, as part of the security score.</p><p>The calculation asks instead of guessing. Without any records and without a <span class="field-label">Business Impact</span> you are asked for one (0 is a valid answer). Only a clear <em>No</em> to the sharing question counts as a no. When a note names a control and also an exception to it ("MFA enforced; no MFA for payroll"), the control lowers nothing and the result page shows both parts, so that you can settle it. An ISO 27001 certificate counts from its first day to its last, unless its document says that it does not cover the service you use. The result page also shows the yearly loss before your organization's own rules, such as the one for the vendor's tier, and the list of saved versions shows how much each save changed the figure.</p><p><strong>Confirming a certificate.</strong> An ISO 27001 certificate lowers a figure only after Cyber TPRM or an administrator has opened it and confirmed it on the vendor's Documents tab. If its dates or file change later, it must be confirmed again. It says that a certificate exists, not how single controls work. If the security score is left blank, the grade of the vendor's own scores is used; if the vendor has none, you are asked for one. A loss scenario run for a past date uses the answers as they were on that date, or says that they are no longer known. A rating from a source that is switched off does not count today. Cyber TPRM and administrators can also tick the box on the form themselves; for others it counts only with a confirmed certificate.</p>
    <p><strong>Loss scenarios</strong> are a separate way to look at risk, beside the analysis above, whose figures they do not change. They are off until an administrator switches them on under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">FAIR Defaults</span>. After that, administrators, Cyber TPRM and Legal find <span class="menu-label">Loss Scenarios</span> under <span class="menu-label">Modules</span>.</p><p>A scenario names one service, one thing that could happen, how often it happens and what each event costs. There is no built-in rate: you enter one and say where it comes from. The page works out many simulated years and shows the average, the chance of any loss, and what bad years cost. Every change is a new version. Administrators and Cyber TPRM approve a version with a reason; until then it is marked as a test.</p><p>If the rate depends on how good the vendor's controls are, the evidence page lists what questionnaires, certificates, ratings and your own checks say, what counts, and why the rest does not. Findings that disagree count for nothing good until someone decides.</p><p>Choose several scenarios to look at them together: an outage that reaches several vendors then counts once. Your own insurance and contracts can be taken off the result. A vendor's insurance is never counted, because it pays the vendor.</p>
    <p><strong>Drafts</strong> are not on the FAIR dashboard; find them under <span class="menu-label">Reports</span> with the Draft filter. A draft that was never completed is deleted once it has not been changed for 5 days (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>, FAIR Draft Cleanup). An analysis that was completed before is kept.</p>
    <p><strong>One analysis for each vendor.</strong> Starting a new analysis for a vendor that has one opens that one, and an import or a completed questionnaire updates it. The author, administrators and Cyber TPRM can change it; Legal can change only its own. Every submitted result stays in the history on the result page, with who saved it. A draft of changes does not touch the completed result: that stays in use until the draft is submitted. Vendors that still have several analyses are listed for administrators on the FAIR dashboard; they choose the one to keep, and the others join its history.</p>
</div>

<div class="doc-section" id="tprm-fourth-party">
    <h2>4th Party Risk</h2>
    <p>Track the vendors that <em>your vendors</em> rely on. If your cloud provider uses a subcontractor for data storage, that is a 4th-party risk. From the sidebar you can open <span class="menu-label">4th Party Risk</span> (technology concentration), <span class="menu-label">CVE Search</span>, and <span class="menu-label">Subprocessors</span>. It is available to administrators and Cyber TPRM users; auditors can view but not act.</p>

    <h3>Waive a CVE for a vendor</h3>
    <p>If a CVE does not apply to a vendor, open <span class="menu-label">CVE Search</span>, find it, and click the waive icon in the <strong>Status</strong> column. Enter a reason and confirm. The CVE then no longer counts toward that vendor's score and is left out of its pages and reports. The finding itself is kept: click the X next to <strong>Waived</strong> to remove the waiver, and the CVE counts again. Both actions are written to the audit log with the user, vendor, CVE and reason.</p>

    <h3>Subprocessor concentration</h3>
    <p>Open <span class="menu-label">Subprocessors</span> to see the <strong>Subprocessor Concentration</strong> view: every subprocessor your vendors have declared, and how many of your vendors use each one. A subprocessor shared across several vendors is highlighted &mdash; that shared dependency is supply-chain concentration risk. (Subprocessors are added to a vendor from that vendor's detail page.)</p>
    <p>To add many at once, open the vendor's <span class="menu-label">Subprocessors</span> tab and click <span class="btn-label">Import CSV</span>. The dialog offers a CSV template with the columns Subprocessor name, Domain and Description. A subprocessor whose domain is already known is linked to the vendor instead of being added again, and the result lists every row.</p>

    <h3>Find fourth parties in public DNS</h3>
    <p>A vendor's public DNS records show many of the services it uses, such as email, help desk or single sign-on. An administrator switches on the job <strong>Fourth Party Discovery</strong> under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>. It checks each vendor once a week and sends only DNS questions; vendors are not contacted. <span class="menu-label">Subprocessors</span> &rarr; <span class="menu-label">Seen in DNS</span> then lists the services with the records behind them. Click <span class="btn-label">Add to subprocessors</span> or <span class="btn-label">Dismiss</span>; a company that is already on record is used again, not added twice. A finding is a hint, not proof, and changes no score.</p>
    <p>The <span class="menu-label">Cyber To-Do</span> list says when there is something to review: one item for everything the first round found at Tier 1 vendors, and later one for each Tier 1 vendor that starts using a new service. The item goes away when every finding is added or dismissed. The number beside <span class="menu-label">Subprocessors</span> counts the vendors of every tier that still wait. Undecided findings are also shown on the vendor's own <span class="menu-label">Subprocessors</span> tab.</p>

    <h3>Send an assessment to everyone using a subprocessor</h3>
    <p>When a subprocessor concentrates risk, you can survey the vendors that depend on it in one action:</p>
    <ol class="steps">
        <li>On the Subprocessors list, click <span class="btn-label">Send Assessment</span> on that subprocessor's row.</li>
        <li>In the vendor picker, choose which of the vendors using that subprocessor should receive the assessment (or <span class="field-label">Select All Visible</span>), then continue.</li>
        <li>Pick an <span class="field-label">Assessment Template</span> and an <span class="field-label">Expires In</span> window (14, 30, 60, or 90 days), then click <span class="btn-label">Assign Assessment</span>.</li>
    </ol>
    <p>Each selected vendor is emailed the questionnaire (a request-for-information), and a reminder is tracked so follow-ups go out automatically. Vendors with no email on file are skipped, and any send that fails is retried by the reminder job. The same <strong>Assign Assessment</strong> flow is available from the technology-concentration and CVE views.</p>
</div>

<div class="doc-section" id="tprm-shadow-saas">
    <h2>Shadow SaaS Discovery</h2>
    <p>Discover SaaS applications being used across your organization that may not have been formally approved or assessed. Navigate to <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Shadow SaaS</span>. The list can be filled automatically by the <a href="#shadow-saas-grip">Grip</a> or <a href="#shadow-saas-hero">Hero</a> integration, and unsanctioned apps can be blocked in <a href="#zscaler">Zscaler</a>.</p>
    <p>With Grip connected, Shadow SaaS becomes a group with these pages: <span class="menu-label">Applications</span>, <span class="menu-label">New</span>, <span class="menu-label">AI Security</span>, <span class="menu-label">Posture</span>, <span class="menu-label">Identity Threat Detection &amp; Response</span> and <span class="menu-label">Requests</span>.</p>
</div>

<div class="doc-section" id="shadow-saas-requests">
    <h2>Shadow SaaS Request Method</h2>
    <p>When you find an app nobody approved, you can ask the people who use it what they use it for. The <span class="field-label">Shadow SaaS Request Method</span> decides how: through <strong>Grip</strong>, or with <strong>FairTPRM</strong>'s own request emails described here.</p>
    <h3>Setting it up (administrators)</h3>
    <ol class="steps">
        <li>Under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, set <span class="field-label">Shadow SaaS Request Method</span> to <strong>FairTPRM</strong> and click <span class="btn-label">Save Request Method</span>.</li>
        <li>Under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>, open the <strong>Shadow SaaS</strong> tab. Enter who is told when a form comes back, how many days a link is valid, and the choices the email offers (up to 4 buttons). By default these are Personal Use and Business Use. Each button opens a form from the Template Builder.</li>
    </ol>
    <h3>Sending a request</h3>
    <ol class="steps">
        <li>Open <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Requests</span> and click <span class="btn-label">New Request</span>.</li>
        <li>Choose the application, enter the email addresses of the people who use it, and add a note if you like. Click <span class="btn-label">Send Request</span>.</li>
        <li>Each person gets their own expiring link and picks how they use the app. A User Request form ends with a signed attestation; an Onboarding form starts vendor onboarding for the app.</li>
    </ol>
    <h3>Deciding</h3>
    <p>Filter the list by <span class="field-label">Awaiting review</span>, <span class="field-label">Waiting on user</span>, <span class="field-label">Approved</span>, <span class="field-label">Denied</span> or <span class="field-label">Closed</span>, and open a request to decide:</p>
    <ul>
        <li><span class="btn-label">Approve</span> or <span class="btn-label">Approve and onboard</span>, which also creates a draft vendor from the app.</li>
        <li><span class="btn-label">Deny</span>. A decision can be reversed later, with a reason.</li>
        <li><span class="btn-label">Cancel</span> a request nobody answered; its link stops working. Administrators can also delete a request.</li>
    </ul>
</div>

<div class="doc-section" id="shadow-saas-privacy-alerts">
    <h2>Shadow SaaS Privacy Alerts</h2>
    <p>Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span> and open the <strong>Shadow SaaS</strong> tab to configure privacy risk increase alerts.</p>
    <p>When enabled, an email notification is sent to a list of recipients whenever an application's AI-assessed privacy risk rating rises. You can choose:</p>
    <ul>
        <li><strong>Any rise</strong> -- alert whenever the rating increases (e.g., Low to Medium, or Medium to High).</li>
        <li><strong>To High only</strong> -- alert only when the rating reaches High.</li>
    </ul>
    <p>Recipients are entered as a comma-separated list of email addresses. This is useful for security teams who want proactive notification when a Shadow SaaS app's privacy risk worsens.</p>
</div>



<!-- ================================================================
     VENDOR ONBOARDING & PROCUREMENT
     ================================================================ -->
<div class="doc-section" id="onboarding-workflow">
    <h2>Vendor Onboarding &amp; Procurement Onboarding</h2>
    <p>A <strong>vendor onboarding request</strong> is how a new vendor enters the platform. It moves through a series of <strong>statuses</strong> from first draft to final decision. Before the cyber team will review a vendor, the vendor must first be <strong>onboarded through your procurement process</strong> and have a valid <strong>Vendor ID (VID)</strong>. This section explains why, and exactly how it works.</p>

    <h3>The onboarding journey (statuses)</h3>
    <table class="doc-table">
        <tr><th>Status</th><th>What it means</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>The request is being filled in. It has not been sent for review yet.</td></tr>
        <tr><td><span class="status-label">Submitted</span></td><td>The request passed the submission checks and has been sent to the cyber team.</td></tr>
        <tr><td><span class="status-label">In Review</span></td><td>The cyber team is reviewing the vendor.</td></tr>
        <tr><td><span class="status-label">AI Review</span></td><td>The vendor's services use AI and it is in the dedicated AI review stage (see <a href="#ai-review">AI Review</a>).</td></tr>
        <tr><td><span class="status-label">Evaluation</span></td><td>The vendor is being trialed or evaluated.</td></tr>
        <tr><td><span class="status-label">Approved</span></td><td>The vendor has been approved and is onboarded.</td></tr>
        <tr><td><span class="status-label">Rejected</span></td><td>The vendor was not approved.</td></tr>
        <tr><td><span class="status-label">Inactive</span></td><td>The vendor is no longer active.</td></tr>
    </table>

    <h3>Finding your vendor requests</h3>
    <p>Go to <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Stakeholders</span> &rarr; <span class="menu-label">Vendor Onboarding</span>. You will see a searchable list of vendors with their status and quick actions. The columns and actions depend on your role: for example, Procurement sees no tier or security score column and gets View only. Use the filter pills at the top (for example <strong>All</strong>, <strong>Approved</strong>, <strong>Review</strong>) to narrow the list. Use <span class="btn-label">+ New Request</span> to start a new vendor.</p>
    <figure class="doc-figure">
        <img src="app/docs/vendor-onboarding-list.png" alt="Vendor Onboarding Requests list" loading="lazy">
        <figcaption><strong>Vendor Onboarding list.</strong> Search, filter pills, and per-vendor actions. The <strong>Review</strong> filter pill is a single view that combines both <em>In Review</em> and <em>AI Review</em> vendors.</figcaption>
    </figure>

    <h3 id="procurement-onboarding">The two things every vendor needs before review</h3>
    <p>Open a vendor and look at the <strong>Vendor Information</strong> card. Two fields control whether the vendor can be submitted for cyber review:</p>
    <ul>
        <li><strong>Procurement Onboarding</strong> &mdash; a Yes/No field answering the question <em>"Has this vendor completed Procurement Onboarding?"</em> This must be set to <strong>Yes</strong>.</li>
        <li><strong>Vendor ID (VID)</strong> &mdash; the 4&ndash;8 digit identifier assigned to the vendor by your procurement system. This must be a valid 4&ndash;8 digit number.</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/vendor-info-card.png" alt="Vendor Information card showing Procurement Onboarding and Vendor ID fields" loading="lazy">
        <figcaption><strong>Vendor Information card.</strong> The <strong>Vendor ID (VID)</strong> and the procurement-onboarding field both need to be filled in before the vendor can be submitted. <em>Note:</em> a template from an earlier release can still call this field <strong>"VSU Onboarded"</strong>; it is the same field.</figcaption>
    </figure>

    <h3>Submitting a vendor for review</h3>
    <ol class="steps">
        <li>Open the vendor from the <span class="menu-label">Vendor Onboarding</span> list (the request must be in <strong>Draft</strong>).</li>
        <li>In the <strong>Vendor Information</strong> card, set <span class="field-label">Procurement Onboarding</span> to <strong>Yes</strong> and enter a valid <span class="field-label">Vendor ID (VID)</span> (4&ndash;8 digits). Save your changes. Procurement users can set both fields.</li>
        <li>Click <span class="btn-label">Submit for Review</span>. You will be asked to confirm: <em>"Submit this vendor for review? The vendor must have a valid VID and be onboarded at VSU."</em> This applies to the button on the vendor page. A request sent with the onboarding form needs neither, because a new vendor is usually reviewed before procurement can create its Vendor ID.</li>
        <li>If both checks pass, the status changes to <strong>Submitted</strong>; the vendor appears for the cyber team as submitted. No email is sent.</li>
    </ol>
    <div class="callout callout-danger">
        <strong>If submission is blocked,</strong> you will see one of these messages:
        <ul style="margin:8px 0 0;">
            <li>"Cannot submit: Vendor must be onboarded at VSU before submission. Please complete the onboarding assessment with VSU details." &rarr; set <strong>Procurement Onboarding</strong> to <strong>Yes</strong>.</li>
            <li>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits). Please complete the onboarding assessment with the VSU Vendor ID." &rarr; enter a valid 4&ndash;8 digit <strong>Vendor ID</strong>.</li>
        </ul>
        See <a href="#troubleshooting">Troubleshooting</a> for why this rule exists.
    </div>
</div>

<div class="doc-section" id="custom-onboarding">
    <h2>Custom Onboarding Fields &amp; the Custom Data Tab</h2>
    <p>Standard vendor fields (name, domain, tier, VAT, and so on) cover most needs, but every organization tracks something extra. An onboarding template can define <strong>custom fields</strong> that have no standard vendor column. Their values are captured per vendor and shown on the vendor's <strong>Custom Data</strong> tab.</p>

    <h3>Where custom values live: the Custom Data tab</h3>
    <p>Open a vendor from <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Stakeholders</span> &rarr; <span class="menu-label">Vendor Onboarding</span>. A <strong>Custom Data</strong> tab sits alongside the other vendor tabs. It always holds the Questionnaire Respondent, and it also lists the vendor's custom field values when the onboarding template defines any, with a count of how many are on file. Make your changes and click the save button on the tab. Fields are grouped by their template section. Users who are allowed to see a field but not edit it see it marked <em>(view only)</em>.</p>

    <h3>Defining a custom field (administrators)</h3>
    <p>A custom field is just a question on an <strong>Onboarding</strong>-category template whose <span class="field-label">Field Name</span> is one that is <em>not</em> a built-in vendor column. There are two steps, both in the Admin Portal:</p>
    <ol class="steps">
        <li><strong>Register the field name.</strong> Go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span>, click <span class="btn-label">+ Add Field</span>, and add your custom field (lowercase letters, numbers, and underscores; e.g. <code>data_residency_region</code>). Choose a column type (text, number, date, etc.) and the <span class="field-label">Onboarding</span> category.</li>
        <li><strong>Add a question that maps to it.</strong> In <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Template Builder</span>, open your onboarding template, add a question, and set its <span class="field-label">Field Name</span> to the field you just registered. See <a href="#admin-templates">Assessment Template Builder</a>.</li>
    </ol>

    <h3>New field types for richer answers</h3>
    <p>Beyond the existing text, number, date, dropdown, and radio types, questions (custom or standard) can now use:</p>
    <table class="doc-table">
        <tr><th>Type</th><th>What the vendor sees</th></tr>
        <tr><td><strong>Checkboxes</strong></td><td>A multi-select list &mdash; tick every option that applies.</td></tr>
        <tr><td><strong>Button Group (Multi)</strong></td><td>The same multi-select, shown as a row of toggle buttons.</td></tr>
        <tr><td><strong>Phone</strong></td><td>A phone number with a country-code &amp; flag picker (see <a href="#question-types">Phone &amp; VAT Question Types</a>).</td></tr>
        <tr><td><strong>VAT Number</strong></td><td>An EU VAT number with double entry and live VIES validation (see <a href="#question-types">Phone &amp; VAT Question Types</a>).</td></tr>
    </table>
    <p>The single-select counterparts (<strong>Dropdown</strong>, <strong>Radio Buttons</strong>, <strong>Button Group</strong>) are still available. Multi-select types need an <span class="field-label">Options</span> list (one per line).</p>

    <h3>Controlling who can see and edit a field (role-based gating)</h3>
    <p>On onboarding templates, each <strong>custom</strong> section and question carries two role controls, so you can keep sensitive fields away from people who should not see them:</p>
    <ul>
        <li><span class="field-label">Visible to Roles</span> &mdash; which roles can <em>see</em> the field.</li>
        <li><span class="field-label">Visible and Editable Roles</span> &mdash; which roles can <em>edit</em> it.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Custom fields are private by default.</strong> Unlike a standard question, a custom field is hidden until you grant a role. Until a role is granted, only super administrators can see or edit it. A field a viewer is not allowed to see is left out of the Custom Data tab, the vendor page, the CSV export, and the API for that person. (This grant-only default applies to custom fields; standard onboarding questions are never gated this way.)
    </div>
    <p>Both a section's grant and a question's grant must allow a person before they see that question, so you can hide a whole section or just individual fields within it.</p>

    <h3>Custom values in exports and the API</h3>
    <ul>
        <li><strong>CSV export.</strong> On the <span class="menu-label">Vendor Onboarding</span> list, <span class="btn-label">Export CSV</span> (administrators and Cyber TPRM) now adds one column per custom field, named <code>custom:&lt;field_name&gt;</code>, alongside the standard columns.</li>
        <li><strong>REST API.</strong> The single-vendor response (<code>GET /vendors/{id}</code>) includes a <code>custom_onboarding_data</code> array; each entry has <code>field_name</code>, <code>label</code>, <code>value</code>, <code>type</code>, <code>section</code>, and <code>template_name</code>.</li>
    </ul>
    <p>Both read from the same place as the Custom Data tab and honor the same role-based visibility &mdash; a field the caller (or the API key's owner) cannot see is blanked or omitted.</p>
</div>

<div class="doc-section" id="ai-review">
    <h2>AI Review for Vendors</h2>
    <p>Some vendors provide services that use artificial intelligence. These vendors can carry different risks, so a dedicated <strong>AI Review</strong> status tracks them separately during the review process.</p>

    <h3>How a vendor enters AI Review</h3>
    <p>On the <strong>Vendor Information</strong> card there is a <span class="field-label">Services Use AI</span> field. When this is set to <strong>Yes</strong>, an authorized reviewer (a <strong>Cyber TPRM</strong> user or <strong>Administrator</strong>) sees a <span class="btn-label">Force AI Review</span> link directly beneath that field.</p>
    <ol class="steps">
        <li>Open the vendor and confirm <span class="field-label">Services Use AI</span> is set to <strong>Yes</strong>.</li>
        <li>Click <span class="btn-label">Force AI Review</span>. Confirm the prompt: <em>"Force this vendor into AI Review?"</em></li>
        <li>The vendor's status changes to <strong>AI Review</strong>.</li>
    </ol>
    <div class="callout callout-info">
        <strong>Why might the link not appear?</strong> The <strong>Force AI Review</strong> link only shows when (1) you have permission to approve, (2) <strong>Services Use AI</strong> is <strong>Yes</strong>, and (3) the vendor is not already in AI Review. When it is not Yes, set it on the vendor first.
    </div>
    <p>On the <a href="#procurement-cyber-status">Procurement Cyber Status</a> page and on the vendor list's <strong>Review</strong> filter, vendors in <strong>In Review</strong> and <strong>AI Review</strong> are shown together &mdash; so nothing in review is ever hidden just because it is being reviewed with AI.</p>
</div>

<div class="doc-section" id="procurement-cyber-status">
    <h2>Procurement Cyber Status</h2>
    <p>The <strong>Cyber Status</strong> page gives the <strong>procurement team</strong> a simple, always-current view of which vendors the cyber team is reviewing and what the latest word is on each one &mdash; without needing access to the full security tooling. The cyber team posts short, dated updates; procurement reads them here (and in a weekly email).</p>
    <p>Open it from <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Procurement</span> &rarr; <span class="menu-label">Cyber Status</span>. It is available to <strong>Procurement</strong>, <strong>Legal</strong>, <strong>Cyber TPRM</strong>, and <strong>Administrator</strong> users.</p>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status.png" alt="Procurement Cyber Status page" loading="lazy">
        <figcaption><strong>Procurement &rarr; Cyber Status.</strong> Lists every vendor whose status is <em>In Review</em> or <em>AI Review</em>, with the number of updates and the date of the latest update. When no vendors are in review the table is replaced by a "No vendors in review" message.</figcaption>
    </figure>

    <h3>Reading a vendor's update history</h3>
    <ol class="steps">
        <li>Click a vendor's name in the <strong>Vendors in Review</strong> table.</li>
        <li>The <strong>Procurement Update History</strong> panel opens, showing every update newest-first: the date and time, who wrote it, the vendor's status at that time, and the note itself.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status-updates.png" alt="Procurement Update History for a vendor in review" loading="lazy">
        <figcaption><strong>A vendor's update history.</strong> Clicking a vendor name opens its <strong>Procurement Update History</strong>. Each entry shows the date and time, the author, a badge for the vendor's status when the note was written, and the cyber team's note &mdash; so procurement can see exactly where each review stands. Long histories are paged with the <em>Show&nbsp;per&nbsp;page</em> control.</figcaption>
    </figure>

    <h3>For cyber reviewers: posting an update to procurement</h3>
    <p>Cyber TPRM users and admins can post an update for one or more vendors at once:</p>
    <ol class="steps">
        <li>On the <strong>Cyber Status</strong> page, tick the checkbox next to each vendor you want to update.</li>
        <li>Click <span class="btn-label">Provide Procurement with Update</span>.</li>
        <li>In the <strong>Provide Procurement with Update</strong> window, type your note in the <span class="field-label">Update</span> box.</li>
        <li>Optionally use <span class="field-label">Change status</span> to move the vendor(s) forward (for example to <strong>Evaluation</strong>, <strong>Approved</strong>, or <strong>Rejected</strong>). Leave it on <em>Keep current status</em> to only add a note.</li>
        <li>Click <span class="btn-label">Save Update</span>. The update is recorded against every selected vendor.</li>
    </ol>

    <h3>The weekly procurement digest email</h3>
    <p>To keep procurement informed without anyone logging in, the platform can email a <strong>weekly digest</strong> listing every vendor in review together with its most recent update. By default this is sent <strong>every Monday at 7:00 AM</strong>.</p>
    <ol class="steps">
        <li>An administrator goes to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>, clicks the <strong>Procurement</strong> tab and finds the <strong>Procurement Update Digest</strong> options.</li>
        <li>Set <span class="field-label">Enable Procurement Digest</span> to <strong>Enabled</strong> and enter one or more email addresses in <span class="field-label">Digest Recipients</span> (separated by commas).</li>
        <li>Click <span class="btn-label">Save Settings</span>. You can also send one immediately with <span class="btn-label">Send digest now</span> to test it.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-scheduler.png" alt="Admin Scheduler showing the Procurement Update Digest job" loading="lazy">
        <figcaption><strong>Admin &rarr; Scheduler.</strong> The <strong>Procurement Update Digest</strong> job (near the bottom of the list) runs weekly. The Scheduler is where admins enable, disable, and time all automated jobs.</figcaption>
    </figure>
</div>

<!-- ================================================================
     INTEGRATIONS: GRIP, HERO, ZSCALER
     ================================================================ -->
<div class="doc-section" id="shadow-saas-grip">
    <h2>Grip Shadow SaaS Integration</h2>
    <p>"Shadow SaaS" means cloud apps that employees use which were never formally approved. <strong>Grip Security</strong> is a service that discovers these apps. Connect your Grip account and the platform automatically pulls in the apps Grip finds, along with how many people use each one, a risk score, and security alerts, and lists them on your <a href="#tprm-shadow-saas">Shadow SaaS</a> page.</p>
    <p>It is configured by an administrator at <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> on the <strong>Grip</strong> tab. Grip is one of two Shadow SaaS providers (the other is <a href="#shadow-saas-hero">Hero</a>); only one can be enabled at a time.</p>

    <h3>Connecting Grip (step by step)</h3>
    <ol class="steps">
        <li>In Grip, create an <strong>API token</strong> and note your tenant's base URL (it ends in <code>/public/saas</code>, for example <code>https://tenant.dep.grip.security/public/saas</code>).</li>
        <li>In the platform, go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> and find the <strong>Grip Security Connection</strong> card.</li>
        <li>Tick <span class="field-label">Enable Grip Security integration</span>.</li>
        <li>Paste your tenant URL into <span class="field-label">Server (Tenant Base URL)</span> and your token into <span class="field-label">API Token</span>.</li>
        <li>Click <span class="btn-label">Save Configuration</span>, then click <span class="btn-label">Test Connection</span> to confirm. A success message looks like <em>"Connected to Grip — sample returned 1 record(s)"</em>.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grip-card.png" alt="Grip Security Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Grip Security Connection.</strong> Enter your tenant URL and API token, save, then test.</figcaption>
    </figure>

    <h3>Keeping it up to date automatically</h3>
    <p>Use the shared <strong>Scheduled Rehydration</strong> card (below the provider tabs) to refresh the enabled provider's data on a schedule. Tick <span class="field-label">Enable scheduled rehydration</span> and enter a <span class="field-label">Schedule (cron expression)</span> &mdash; for example <code>0 2 * * *</code> for daily at 2&nbsp;AM; the card shows a plain-English summary of what you typed. The job is installed into the system scheduler automatically (no manual server steps) and survives restarts. You can also click <span class="btn-label">Run Now</span> to refresh immediately. The same schedule serves whichever provider (Grip or Hero) is currently enabled.</p>

    <h3>What you'll see afterward</h3>
    <p>Discovered apps appear on the <span class="menu-label">Shadow SaaS</span> page as <strong>Pending</strong> entries with a risk score (shown on a 1&ndash;5 scale), category, and number of users. On a Pending app you can <strong>Deny</strong> it (mark it unsanctioned, and optionally block it in Zscaler) or <strong>Dismiss</strong> it. To onboard apps as vendors, tick them and click <span class="btn-label">Onboard Selected</span>. An app you denied shows an <strong>Allow</strong> button, which onboards it as a vendor and removes the Zscaler block. While Grip is connected, the Dismiss button is named <strong>Tolerate</strong> and the status shows <strong>Tolerated</strong>.</p>
    <figure class="doc-figure">
        <img src="app/docs/shadow-saas.png" alt="Shadow SaaS list page" loading="lazy">
        <figcaption><strong>The Shadow SaaS page.</strong> Discovered and imported apps with their risk and actions. Apps onboarded as vendors are skipped on future syncs, and anything you dismiss or tolerate stays that way unless its state is changed in Grip.</figcaption>
    </figure>

    <h3>Live vs. Local (cached) data source</h3>
    <p>On the Grip Security Connection card, <span class="field-label">Data source</span> controls where Grip pages read from:</p>
    <ul>
        <li><strong>Live</strong> &mdash; calls the Grip API for each page. Always current, but heavier on the API.</li>
        <li><strong>Local (Hydrated/cached)</strong> &mdash; serves from the copy of Grip data held in the platform's database. Lighter on the API. In Local mode each sync <strong>fully refreshes</strong> that copy; between syncs pages serve from the snapshot rather than calling Grip.</li>
    </ul>

    <h3>Watching and controlling a sync</h3>
    <p>While a sync is running, the <strong>Last Sync</strong> card shows a live progress readout &mdash; <em>&ldquo;Hydrating per-app rosters &mdash; NN% (D / T apps)&rdquo;</em> &mdash; above a <span class="btn-label">Stop Sync</span> button that cooperatively cancels the run. To wipe the locally-served Grip data entirely, use <span class="btn-label">Truncate Data</span> on the same card: it clears the Grip mirror tables, the Grip rows on the Shadow SaaS list, and the Grip telemetry stamped on vendor records (the SaaS Data tab). Your sync history is kept, and the next sync re-hydrates everything from Grip.</p>

    <h3>SecurityScorecard (SSC) rating</h3>
    <p>When Grip is connected, an <strong>SSC</strong> column shows each app or vendor's <strong>SecurityScorecard</strong> letter grade (A&ndash;F) on the Shadow SaaS list and on the vendor SRS list, and on the vendor's SaaS Data tab. It appears only while Grip is enabled.</p>

    <h3>The vendor &ldquo;SaaS Data&rdquo; tab</h3>
    <p>When a vendor matches a Grip-discovered app, a read-only <strong>SaaS Data</strong> tab appears on that vendor's page, surfacing the Grip telemetry gathered during sync without leaving the vendor: <strong>First Discovered</strong>, <strong>Active Accounts</strong> (a link into the affected-users list), <strong>Last Known Usage</strong>, app classification, the <strong>Security Scorecard</strong> grade, category, AI depth, compliance signals, and SAML/MFA support.</p>

    <h3>Grip breach alerts</h3>
    <p>Grip can also feed security incidents into the platform. Tick <span class="field-label">Flow Grip breach information into Breach / Cyber Alerts</span> on the connection card and Grip &ldquo;Security Incident Detected&rdquo; alerts are written into your <a href="#breach-alerts">Breach / Cyber Alerts</a> list on each sync. (This also requires the Breach/Cyber Alerts feature to be enabled under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>.)</p>
    <div class="callout callout-info">
        <strong>Personal data is encrypted at rest.</strong> Names, email addresses, and other personal details in the cached Grip data are encrypted in the database and decrypted only when shown in the app or returned by the API. This is automatic and needs no configuration.
    </div>
</div>

<div class="doc-section" id="posture-management-role">
    <h2>Posture Management Role (Grip)</h2>
    <p>Grip checks the security settings of your connected SaaS tenants, for example an Okta tenant or a Microsoft 365 tenant, and the results appear under <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Posture</span> &rarr; <span class="menu-label">Posture Management</span>. The <strong>Posture Management</strong> group lets you give someone access to the posture of <em>chosen</em> tenants only. An Okta administrator, for example, can see the Okta tenant's posture without seeing anything else in the platform. The group is offered only while the <a href="#shadow-saas-grip">Grip integration</a> is enabled.</p>

    <h3>What a Posture Management user sees</h3>
    <ul>
        <li><strong>Posture Management</strong> for their tenants only: the posture score, the tenant and security-domain cards, the list of checks, and each check's findings. A check of any other tenant cannot be opened.</li>
        <li><strong>ITDR</strong> (identity threats) for their tenants only. Grip does not say which tenant a threat came from, so a threat is shown only when exactly one connected tenant comes from the same product (for example an Azure AD threat and the one Microsoft 365 tenant). A threat that could belong to more than one tenant is hidden from them.</li>
        <li>No other Shadow SaaS page. A user whose only group is Posture Management goes straight to Posture Management after signing in.</li>
        <li>They cannot refresh data from Grip or waive findings themselves; they can <strong>request</strong> a waiver (see below).</li>
    </ul>
    <p>Administrators, Cyber TPRM, and Auditor users keep seeing every tenant, exactly as before.</p>

    <h3>Granting tenant access (step by step)</h3>
    <ol class="steps">
        <li>Go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> and click the <span class="btn-label">Groups</span> button on the user's row.</li>
        <li>Tick <span class="field-label">Posture Management</span>. A list of the <strong>connected SaaS tenants</strong> appears below the groups. These are the tenants Grip reports posture checks for, with each tenant's product and number of checks.</li>
        <li>Tick the tenants this user may see, for example <em>Okta SSPM</em> and <em>O365</em>.</li>
        <li>Click <span class="btn-label">Save Assignments</span>. The change is recorded in the activity log.</li>
    </ol>
    <p>To change the tenants later, open the same dialog and tick or untick them. Removing the user from the group also removes their tenant access. If no tenants appear, run a Grip sync first: tenants are listed once Grip has returned posture checks.</p>

    <h3>Requesting and approving waivers</h3>
    <p>A waiver says a finding is an accepted risk, so it no longer counts against the posture score. Posture Management users can ask for one; only an approver can grant it.</p>
    <ol class="steps">
        <li>The user opens a check, ticks the findings, writes a <span class="field-label">Justification</span>, optionally sets an expiry date, and clicks <span class="btn-label">Request waiver for selected</span>.</li>
        <li>The findings show <strong>Awaiting approval</strong>. A request changes nothing yet: the check keeps its status and the score is unchanged. The user can <span class="btn-label">Withdraw</span> a pending request.</li>
        <li>Approvers (Administrator and Cyber TPRM) see <strong>Waiver requests awaiting your approval</strong> on the Posture Management page and a count next to Posture Management in the sidebar. They open the check and click <span class="btn-label">Approve</span>, or <span class="btn-label">Reject</span> with an optional reason.</li>
        <li>On approval the platform first confirms that Grip still reports the finding and that the expiry date is still valid, then creates the waiver. The waiver shows who requested it. If Grip no longer reports the finding, the request is closed instead.</li>
    </ol>
    <p>Users see the outcome of their requests, and any reason given, under <strong>Your waiver requests</strong> on the Posture Management page.</p>

    <h3>Email notifications</h3>
    <p>When email is enabled, each new request is emailed to every approver who can see all tenants, and each decision is emailed back to the person who asked. Withdrawing a request sends nothing. The emails name the check and the tenant and link to the check, but never name the finding itself, because findings can identify people. The wording is edited under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span> &rarr; <strong>Shadow SaaS</strong> (templates <em>Posture Waiver Requested</em> and <em>Posture Waiver Decided</em>).</p>
    <p>To stop these emails, untick <span class="field-label">Send posture waiver emails</span> on the same tab. Requests and approvals keep working; only the emails stop.</p>
    <p>To send new requests to specific addresses instead, for example a shared mailbox, enter them in <span class="field-label">Waiver request recipients</span> on the same tab, separated by commas. When that box is empty, every approver who sees all tenants is emailed. Decision emails always go to the requester.</p>

    <h3>Permissions on the ACL Groups page</h3>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">ACL Groups</span> shows a <strong>Posture Management (Grip)</strong> section with three permissions:</p>
    <table class="doc-table">
        <tr><th>Permission</th><th>What it allows</th></tr>
        <tr><td><code>posture.view</code></td><td>See Posture Management and ITDR for the tenants granted to the user</td></tr>
        <tr><td><code>posture.waiver_request</code></td><td>Request waivers for findings of those tenants</td></tr>
        <tr><td><code>posture.waiver_approve</code></td><td>Approve or reject waiver requests</td></tr>
    </table>
    <p>The Posture Management group has view and request; Administrator and Cyber TPRM have all three; Auditor has view. Built-in groups cannot be changed, but you can create a custom group and give it these permissions. A custom group with <code>posture.view</code> also gets the tenant list in the Groups dialog.</p>

    <h3>Dashboard card</h3>
    <p>With Grip connected, the dashboard can show a <strong>Posture Management</strong> card with the posture score, the number of failing checks, and the number of connected tenants. Approvers also see how many waiver requests are waiting; other users see how many high-severity checks are failing. Posture Management users see the figures for their own tenants only. Choose which cards appear under <span class="menu-label">Profile</span> &rarr; <strong>Dashboard Modules</strong> (up to 10).</p>
</div>

<div class="doc-section" id="shadow-saas-hero">
    <h2>Hero Shadow SaaS Integration</h2>
    <p><strong>HERO Security</strong> is an alternative Shadow SaaS provider. Instead of Grip, you can connect a HERO account and the platform pulls the vendors HERO discovers &mdash; with their status, a risk score, the most-active contact, and a user count &mdash; into the same <a href="#tprm-shadow-saas">Shadow SaaS</a> list. Grip and Hero are <strong>mutually exclusive</strong>: enabling Hero automatically disables Grip (and vice-versa), so the list is always fed by exactly one provider.</p>
    <p>It is configured by an administrator at <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> on the <strong>Hero</strong> tab.</p>

    <h3>Connecting Hero (step by step)</h3>
    <ol class="steps">
        <li>In the HERO admin panel, create an <strong>API client</strong> and copy its <strong>Client ID</strong> and <strong>Client Secret</strong> (the secret is shown only once).</li>
        <li>In the platform, go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> and open the <strong>Hero</strong> tab to find the <strong>HERO Security Connection</strong> card.</li>
        <li>Tick <span class="field-label">Enable HERO Security integration</span> (this disables Grip).</li>
        <li>Leave <span class="field-label">Server (Base URL)</span> as <code>https://api.herosecurity.ai/stable</code> unless told otherwise, and paste your <span class="field-label">Client ID</span> and <span class="field-label">Client Secret</span>.</li>
        <li>Click <span class="btn-label">Save Configuration</span>, then <span class="btn-label">Test Connection</span>. A success message looks like <em>"Connected to HERO — sample returned 1 record(s)"</em>.</li>
    </ol>

    <h3>What you'll see afterward</h3>
    <p>HERO vendors appear on the <span class="menu-label">Shadow SaaS</span> page the same way Grip apps do &mdash; as <strong>Pending</strong> entries you can Deny or Dismiss, or onboard as vendors with <span class="btn-label">Onboard Selected</span>. For each vendor the platform records:</p>
    <ul>
        <li><strong>Risk Score (1&ndash;5)</strong> &mdash; derived from the most severe open security issue HERO has for that vendor (critical&nbsp;=&nbsp;5 down to low&nbsp;=&nbsp;2; vendors with no open issues are left unscored). This is the same 1&ndash;5 scale Grip uses.</li>
        <li><strong>Relationship Manager</strong> &mdash; the vendor's most-active observed contact (the user with the highest email activity).</li>
        <li><strong>Number of Users</strong> &mdash; how many users were observed interacting with the vendor.</li>
        <li><strong>Risk Type</strong> &mdash; a summary of HERO's engagement signals (authorization, activity, commercial engagement) and the open-issue count.</li>
    </ul>
    <p>Some columns that other sources provide (application category, MFA support, breach history, traffic volumes, file-sharing) are not part of the HERO API, so they remain blank for Hero rows.</p>

    <div class="callout callout-info">
        <strong>Heads-up on sync time.</strong> HERO returns its data per vendor and rate-limits requests, so a full refresh of a large tenant runs for several minutes in the background. The scheduled job and "Run Now" both pace themselves automatically to stay within HERO's limits.
    </div>
</div>

<div class="doc-section" id="zscaler">
    <h2>Zscaler Blocking Integration</h2>
    <p><strong>Zscaler</strong> is a web-security service that can block access to websites. With this integration, when you <strong>Deny</strong> an unsanctioned app on the Shadow SaaS page, the platform can automatically add that app's web domain to a blocking list in your Zscaler account &mdash; so people can no longer reach it. Clicking <strong>Allow</strong> later onboards the app as a vendor and removes the block.</p>
    <p>It is configured by an administrator at <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>, on the <strong>Zscaler Connection</strong> card.</p>

    <h3>Connecting Zscaler (step by step)</h3>
    <ol class="steps">
        <li>In Zscaler (ZIdentity), create an <strong>API Client</strong> and copy its <strong>Client ID</strong> and <strong>Client Secret</strong>. Note your <strong>vanity domain</strong> (the part before <code>.zslogin.net</code>).</li>
        <li>In ZIA, create (or pick) a <strong>custom URL Category</strong> that the blocked domains will be added to, and note its exact name.</li>
        <li>In the platform's <strong>Zscaler Connection</strong> card, tick <span class="field-label">Enable Zscaler URL-Category blocking on Deny</span>.</li>
        <li>Fill in <span class="field-label">API URL</span> (default <code>https://api.zsapi.net</code>), <span class="field-label">ZIdentity Vanity Domain</span>, <span class="field-label">Client ID</span>, <span class="field-label">Client Secret</span>, and the <span class="field-label">URL Category</span> name.</li>
        <li>Click <span class="btn-label">Save Configuration</span>, then <span class="btn-label">Test Connection</span> to confirm the credentials work.</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/zscaler-card.png" alt="Zscaler Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Zscaler Connection.</strong> When enabled, the <strong>Deny</strong> button on a Shadow SaaS app adds its domain to the URL Category you name here. The category must already exist in Zscaler.</figcaption>
    </figure>
    <div class="callout callout-info">
        <strong>If blocking is turned off,</strong> denying an app only marks it unsanctioned in the platform; nothing is sent to Zscaler. You will see <em>"Marked unsanctioned. Zscaler integration is not enabled; domain was not blocked."</em>
    </div>
</div>


<div class="doc-section" id="breach-alerts">
    <h2>Breach / Cyber Alerts</h2>
    <p>The <strong>Breach / Cyber Alerts</strong> page collects breach and threat-intelligence signals for your vendor supply chain in one place. Open it from <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Breach / Cyber Alerts</span> &rarr; <span class="menu-label">Breach Alerts</span>; a red badge shows the number of new alerts. Administrators, Cyber TPRM users and auditors can see it.</p>

    <h3>Where alerts come from</h3>
    <p>Alerts include breaches surfaced by the AI Breach &amp; OSINT scanners (see <a href="#admin-ai">AI Integration</a>) and, when enabled, security incidents from <a href="#shadow-saas-grip">Grip</a>. Each alert shows the affected entity, users potentially impacted, technology, and when it was detected. An incident on a SaaS app you have <strong>not</strong> onboarded as a vendor is tagged <strong>&ldquo;Shadow SaaS&rdquo;</strong> with the number of users potentially impacted; if that app is later onboarded, future incidents attach to the vendor instead. Open an alert to see the affected vendors, each with a link.</p>

    <h3>Who was affected</h3>
    <p>For a Grip-sourced incident, the impacted-user count links to an <strong>affected-users</strong> list for that app. The list is paged and filterable (for example by authentication method), and has a <strong>Search by name or email</strong> box to find a specific person. Because the roster is stored encrypted, the search runs over the decrypted data in the application, so it works the same as sorting and paging.</p>

    <h3>Working through alerts in bulk</h3>
    <p>Administrators and Cyber TPRM users get a multi-select toolbar on the list. Tick the alerts you want (or use <strong>Check all</strong>) and apply an action to all of them at once:</p>
    <ul>
        <li><span class="btn-label">Acknowledge</span> &mdash; mark the alerts as seen.</li>
        <li><span class="btn-label">False Positive</span> &mdash; mark them as not a real issue.</li>
        <li><span class="btn-label">Delete</span> &mdash; remove them. <strong>Administrators only</strong>, and confirmed before it runs.</li>
    </ul>
</div>


<!-- ================================================================
     LEGAL: CCPA AND CONTRACTS (CLM)
     ================================================================ -->
<div class="doc-section" id="legal-overview">
    <h2>The Legal Section: CCPA and Contracts (CLM)</h2>
    <p>The <span class="menu-label">Legal</span> section of the sidebar holds two optional modules. Both are off until an administrator turns them on.</p>
    <ol class="steps">
        <li>Go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>.</li>
        <li>Switch on the <strong>CCPA Module</strong>, <strong>Contract Lifecycle Management (CLM)</strong>, or both, and click <span class="btn-label">Save Features</span>.</li>
        <li>Give people the right groups under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> with the <span class="btn-label">Groups</span> button, for example <strong>Legal</strong> or <strong>Procurement</strong>.</li>
    </ol>
    <p>Switching a module off hides its pages, templates and questions. Its data is kept and comes back when you switch it on again.</p>
    <h3>Where everything is</h3>
    <table class="doc-table">
        <tr><th>Page</th><th>What you do there</th><th>Who sees it</th></tr>
        <tr><td><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contracts (CLM)</span></td><td>The contract list, new contracts, renewals, approvals waiting for you. It links to the dashboard, the playbook, the import page and the settings</td><td>Legal, Procurement, Cyber TPRM, Administrators *</td></tr>
        <tr><td><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contract dashboard</span></td><td>Charts and a list of contracts that need attention</td><td>The same people</td></tr>
        <tr><td><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">CCPA Vendors</span></td><td>Vendors in scope for the CCPA, their questionnaire and their gaps</td><td>Legal, Cyber TPRM, Administrators</td></tr>
        <tr><td><span class="menu-label">Pending Signatures</span> (top of the sidebar)</td><td>Contracts waiting for your signature</td><td>Authorized Signers</td></tr>
        <tr><td><span class="menu-label">CLM Settings</span> (on the Contracts page, or <span class="menu-label">Admin</span> &rarr; <span class="menu-label">CLM settings</span>)</td><td>Access policy, approval rules, alerts, and the connections to Microsoft 365, DocuSign and Acrobat Sign</td><td>The people who manage contracts; connections are for administrators</td></tr>
    </table>
    <p>* This is the default. The <a href="#legal-clm-access">Contract Access Policy</a> can change who reads and who manages contracts.</p>
    <h3>A contract from start to finish</h3>
    <ol>
        <li>Procurement or Legal <a href="#legal-clm-create">creates the contract</a> and uploads the first draft.</li>
        <li>Legal <a href="#legal-clm-ai">checks it against the playbook</a> and the vendor's risk, and adds missing protections.</li>
        <li>Legal <a href="#legal-contract-portal">shares it with the other party</a> and works through their changes.</li>
        <li>Colleagues <a href="#legal-clm-approval-rules">approve</a> the final version after a <a href="#legal-clm-final-review">final review</a>.</li>
        <li>It is <a href="#legal-contract-signature">signed</a> and becomes Executed.</li>
        <li><a href="#legal-clm-renewals">Renewal alerts</a> remind you in time to renew, renegotiate or give notice.</li>
    </ol>
</div>

<div class="doc-section" id="legal-ccpa">
    <h2>CCPA Vendors</h2>
    <p>The <strong>CCPA Module</strong> helps you find and assess vendors that handle personal information of California residents under the California Consumer Privacy Act. An administrator turns it on in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>.</p>
    <h3>1. The onboarding form asks the scoping questions</h3>
    <p>New vendor requests get a <strong>California Privacy (CCPA)</strong> section with five short questions: whether the vendor will access personal information of California residents, whether it does ad tracking or uses our data for itself, whether the data is sensitive, whether the vendor supplies personal data to us, and whether minors under 16 or automated decisions are involved. The answers decide three things:</p>
    <ul>
        <li><strong>Status:</strong> <span class="status-label">In CCPA scope</span>, <span class="status-label">Not in CCPA scope</span> or <span class="status-label">Not assessed</span>.</li>
        <li><strong>Risk:</strong> High risk or Standard risk.</li>
        <li><strong>Likely role:</strong> service provider or contractor, third party (sale or sharing), or data source or broker. Legal confirms the role.</li>
    </ul>
    <p>When a vendor turns out to be in scope it gets a CCPA badge and the <strong>Legal</strong> group is emailed. The result is shown on the <strong>California Privacy (CCPA)</strong> card on the vendor's <strong>Vendor</strong> tab.</p>
    <h3>2. Work the CCPA Vendors list</h3>
    <p>Open <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">CCPA Vendors</span>. The tabs <span class="field-label">In scope</span>, <span class="field-label">Not in scope</span> and <span class="field-label">Not assessed</span> sort the vendors. Each row shows the risk, the likely role, whether the status came from the answers or was set by hand, the state of the questionnaire, and open gaps. On the Vendor Onboarding list, the filter <span class="field-label">CCPA only</span> shows the same vendors.</p>
    <h3>3. Send the questionnaire</h3>
    <ol class="steps">
        <li>Open the vendor and go to its <strong>Assessments</strong> tab.</li>
        <li>Click <span class="btn-label">+ New Assessment</span> and choose <strong>CCPA Vendor Privacy Assessment</strong>.</li>
        <li>Check the recipient and create it. The vendor gets a link by email.</li>
    </ol>
    <p>The questionnaire has 60 questions in 10 sections; questions that do not apply to the vendor stay hidden. It is never sent automatically. Legal, Cyber TPRM and administrators can send it to any vendor.</p>
    <h3>4. Close the gaps</h3>
    <p>Every answer that does not meet the requirement is listed as a <strong>gap</strong> with its legal citation, severity and guidance on what to ask for. The vendor never sees this list. For each gap, record a decision with a note: Open, Remediating, Risk accepted, Resolved or Not applicable. Administrators and Cyber TPRM users can also turn a gap into a follow-up on the vendor's <a href="#tprm-action-plan">Action Plan</a>.</p>
    <h3>Setting the status by hand</h3>
    <p>Administrators and Cyber TPRM users can open <span class="field-label">Set CCPA status manually</span> on the CCPA card, choose the status and give a reason. A manual status stays until you choose <span class="field-label">Use onboarding answers</span> again. Every change is logged.</p>
    <div class="callout callout-info">
        <strong>CCPA and contracts:</strong> when CLM is also on, the contract of a vendor in scope shows a <strong>CCPA runbook</strong> that puts the required terms into the contract. See <a href="#legal-clm-ai">Playbook, AI Review and Runbooks</a>.
    </div>
    <div class="callout callout-warning">
        <strong>Not legal advice:</strong> the scoping result and the gap list help your counsel work faster. They do not replace a legal decision.
    </div>
</div>

<div class="doc-section" id="legal-contracts">
    <h2>Contracts (CLM): Statuses, Versions and Comments</h2>
    <p><strong>Contract Lifecycle Management</strong> keeps every contract, every version of it, and everything that happened to it in one place. An administrator turns it on in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>; open it from <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contracts (CLM)</span>. The <a href="#legal-clm-access">Contract Access Policy</a> decides who reads and who manages contracts.</p>

    <h3>Statuses and who can edit</h3>
    <p>A contract moves through <strong>Intake, Drafting, Legal Review, Negotiation, Approval, Ready for Signature, Executed</strong> (or <strong>Expired</strong> / <strong>Terminated</strong>). Procurement opens requests and can edit them in Intake and Drafting, then sends them to Legal Review. From Legal Review until Approval, procurement can only view a contract unless a legal user gives a named person edit rights on it in the <span class="field-label">Procurement edit access</span> card. <strong>Ready for Signature</strong> locks one final version (no tracked changes, comments or hidden text left in it): nothing new can be uploaded until legal moves the contract back. When procurement sends a contract to Legal Review, its legal owner (or the legal group) gets an email.</p>

    <h3>Versions, comparing and the review of each file</h3>
    <ul>
        <li><strong>Upload</strong> Word (.docx) or PDF files, from your side or the other party's. Every file is kept exactly as uploaded, with its SHA-256 fingerprint, and scanned for malware.</li>
        <li>Each version is reviewed automatically: tracked changes, comments, hidden text, risky content such as macros or external links, and <strong>changes made without track changes</strong> compared with the version it was based on.</li>
        <li><strong>Compare</strong> any two versions and download a Word redline with real tracked changes, or a PDF copy. Word formatting is kept.</li>
        <li><strong>Restore</strong> an earlier version: it is added again as a new version, so nothing is lost.</li>
    </ul>

    <h3>Working with the other party's changes</h3>
    <ol class="steps">
        <li>In the <span class="field-label">Comments</span> card, use <span class="btn-label">Download vN for the other party</span>, or send the secure link described below. Internal comments are left out, and the file carries a hidden reference to the version you sent. N stands for the version number, for example Download v7 for the other party; you get a Word copy that is safe to send to the vendor.</li>
        <li>When their copy comes back, upload it and leave <span class="field-label">Based on</span> on automatic. It is matched to the version you sent, even if you have made newer versions since.</li>
        <li>In the <span class="field-label">Approve or push back</span> card, accept or reject each tracked change, tick <span class="field-label">Put our wording back</span> for changes they made without track changes, or accept or reject all the rest. Your decisions are saved as a new version; their file is kept as received.</li>
    </ol>

    <h3>Comments and notes</h3>
    <p>Word comments in a version are marked <strong>internal</strong> or <strong>shared</strong>. Only shared comments go into the copy for the other party. You can also add a comment to the document, or an internal note that is never written into any file. In a file from the other party, every comment starts internal. Comments by people who are not users here are listed with a button that shares all comments of that person; share the other party's own comments so the conversation stays in the file.</p>

    <h3>AI review and questions (optional)</h3>
    <p>Legal can check a version against its own playbook, ask questions about it and have edits drafted. See <a href="#legal-clm-ai">Playbook, AI Review and Runbooks</a>.</p>

    <h3>Activity log</h3>
    <p>Every upload, download, status change, decision and portal action is recorded in a tamper-evident log: each entry is chained to the one before it, and the page shows whether the chain is intact.</p>
</div>

<div class="doc-section" id="legal-clm-create">
    <h2>Creating a Contract and Finding It Again</h2>
    <h3>New contract</h3>
    <ol class="steps">
        <li>Open <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contracts (CLM)</span> and click <strong>New contract</strong>.</li>
        <li>Enter a <span class="field-label">Title</span> and choose the <span class="field-label">Contract type</span>: Master Services Agreement (MSA), Professional Services Agreement (PSA), Statement of Work (SOW), Order Form, Data Processing Agreement (DPA), Non-Disclosure Agreement (NDA), Business Associate Agreement (BAA), Amendment, Renewal, License Agreement, Side letter or Other.</li>
        <li>Type in the <span class="field-label">Vendor</span> box to find the vendor by company, domain, or contact name or email, and <strong>choose it from the list</strong>. Text you only type links no vendor. The link is what brings the vendor's risk, insurance and CCPA status into the contract.</li>
        <li>Add the <span class="field-label">Counterparty (legal entity)</span>, value, currency and dates you know. Legal can set the <span class="field-label">Legal owner</span>; a <span class="field-label">Procurement/Sourcing owner</span> can be set as well.</li>
        <li>Create it. The contract starts in <span class="status-label">Intake</span>. Upload the first Word or PDF draft on its page.</li>
    </ol>
    <h3>The contract list</h3>
    <ul>
        <li><strong>Tabs:</strong> <span class="field-label">Open</span>, <span class="field-label">Renewals</span>, <span class="field-label">In legal review</span>, <span class="field-label">Ready for signature</span>, <span class="field-label">Closed</span> and <span class="field-label">All</span>. The search box looks through all of them, and <span class="btn-label">Export CSV</span> downloads the list you see.</li>
        <li><strong>Waiting for you:</strong> approvals you were asked for, duties left behind by a colleague, and deletion requests are shown above the list.</li>
    </ul>
    <h3>Contract dashboard</h3>
    <p><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contract dashboard</span> shows open contracts, value in force, what awaits signature, what renews or expires in the next 90 days, how long each stage takes, and which playbook terms vendors push back on most. Click a bar to open the contracts behind it. <span class="field-label">Needs attention</span> lists the ones with a deadline and no decision, a missing or late notice, an insurance gap, or no movement for more than 30 days.</p>
    <h3>Contracts for Procurement</h3>
    <p><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Procurement</span> &rarr; <span class="menu-label">Contracts</span> is a different page: it lists the contract documents filed with vendors. An executed CLM contract is filed there automatically, and its expiration date follows the contract, so Legal and Procurement always work with one date.</p>
</div>

<div class="doc-section" id="legal-clm-ai">
    <h2>Playbook, AI Review, Vendor Risk and Runbooks</h2>
    <h3>The playbook</h3>
    <p>The playbook is Legal's list of clauses with its position on each: the preferred wording, an acceptable fallback, and the red line. Open it with <span class="menu-label">Playbook</span> on the Contracts page. A clause can carry standard clause language, apply to some contract types only, and be required when the vendor has a certain risk, for example when it handles personal information. The platform ships with a default playbook that Legal can change.</p>
    <h3>AI review</h3>
    <p>An administrator turns on <span class="field-label">AI review of contracts</span> under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>, with an AI platform set up under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">AI Integration</span>. Contract text is then sent to that platform.</p>
    <ul>
        <li><strong>Review a version:</strong> each playbook clause gets a result (Meets our position, Acceptable fallback, Worse than our fallback, or Missing) with the quote it is based on. Changes since the last version are explained in plain words. A window shows each step and clause while the review runs.</li>
        <li><strong>Ask about this contract:</strong> type a question such as "Can the vendor change its prices without our consent?". The answer comes only from the contract, with quotes.</li>
        <li><strong>Draft the edits:</strong> the AI turns a suggestion into exact edits. You check them, and the ones you keep become tracked changes in a new version. When several clauses have drafts, <strong>Drafted edits ready to apply</strong> applies the ones you tick together, in one version. A clause the contract does not have yet goes in as a paragraph of its own. A draft that can no longer go in, because its text has changed since, stays on the list: draft it again or take it off.</li>
    </ul>
    <p>Every quote is checked against the document, hidden text is never sent, and text in a contract that tries to instruct the AI is not followed but reported to you. AI review is not legal advice and can miss or misread terms.</p><p>Tracked changes made by your own side are marked as our change. You can keep, withdraw or reword them.</p>
    <h3>Vendor risk and "Add to document"</h3>
    <p>The <span class="field-label">Vendor risk</span> card shows what your own records say about the vendor (onboarding answers, security rating, breach alerts, privacy review) and which protections that calls for. <span class="btn-label">Add to document</span> puts a missing protection into the newest Word version as a tracked change. The other party never sees this card. To add several clauses together, use <strong>Several clauses at once</strong> on the same card: tick the clauses, choose the wording once and press the button. Wording from the AI review is drafted first, so you can check it before it goes in. A clause that cannot be placed is named and does not stop the others.</p><p>For legal, Cyber TPRM and administrators the card also shows the latest completed FAIR analysis of the vendor: the expected loss per year (for price and terms), the cost of one major incident (the worst case, for the liability cap) and a recommended cyber insurance limit. It warns when the contract or the vendor's certificate has less. Do not share these figures with the vendor.</p>
    <h3>Runbooks</h3>
    <p>A runbook is a checklist that appears on the contract page when it applies. Each one can add its missing clauses as tracked changes and shows what is left to do before signature.</p>
    <table class="doc-table">
        <tr><th>Runbook</th><th>Shown when</th><th>What it checks</th></tr>
        <tr><td><strong>CCPA</strong></td><td>The vendor is in CCPA scope</td><td>The vendor's role, the terms the CCPA requires for that role, the questionnaire and its open gaps</td></tr>
        <tr><td><strong>Quantum-safe encryption</strong></td><td>The vendor handles sensitive data</td><td>The post-quantum encryption clause, and whether the vendor's server accepts a quantum-safe key exchange</td></tr>
        <tr><td><strong>Auto-renewal pricing</strong></td><td>The contract renews automatically</td><td>The price stays the same unless both sides sign an amendment, and a notice period is on record</td></tr>
    </table>
</div>

<div class="doc-section" id="legal-clm-word">
    <h2>Editing Together in Word for the Web (SharePoint)</h2>
    <p>Colleagues can edit a draft together in Word for the web. The other party never sees SharePoint; they keep using the secure link.</p>
    <h3>When Microsoft 365 is connected</h3>
    <ol class="steps">
        <li>On the contract, open <span class="field-label">Edit in Word for the web (SharePoint)</span>, choose the version and click <span class="btn-label">Edit in Word for the web</span>. A copy with Track Changes switched on is placed in your SharePoint library.</li>
        <li>Edit and comment on it with your colleagues. <span class="btn-label">Check for changes</span> shows who changed it last.</li>
        <li>Click <span class="btn-label">Bring back as a new version</span>. It becomes a new internal version with the usual checks. Comments made there stay internal until you share them.</li>
    </ol>
    <h3>When it is not connected</h3>
    <p>Download the copy for SharePoint from the same card, place it in SharePoint yourself, and upload the reviewed copy when you are done.</p>
    <h3>Connecting Microsoft 365 (administrators)</h3>
    <p>Open <span class="menu-label">CLM Settings</span> and fill in the <strong>Microsoft 365</strong> card: directory ID, application ID, certificate or client secret, and the SharePoint site and library. The card lists every step for your Microsoft 365 administrator. The app is given access to one site only (Sites.Selected). Click <span class="btn-label">Save and test</span>.</p>
</div>

<div class="doc-section" id="legal-contract-portal">
    <h2>Sharing a Contract with the Other Party (Secure Link)</h2>
    <p>Instead of emailing files back and forth, legal can send the other party's legal team a <strong>secure link</strong>. Through it they can download the version you chose, upload their reply, send you a message, or confirm that they agree.</p>
    <ol class="steps">
        <li>On the contract, open the <span class="field-label">Share with the other party</span> card and <span class="field-label">Send a secure link</span>.</li>
        <li>Enter their email (and name), pick the version to share, how many days the link works (1 to 60, default 14), whether they may upload a reply, and an optional message.</li>
        <li>Click <span class="btn-label">Create link</span>. The link is emailed to them and shown to you to copy. While it works you can show it again with <span class="btn-label">Show link</span>; that is recorded in the activity log.</li>
    </ol>
    <p><strong>What the other party sees:</strong> each time they open the link in a new browser, we email them a 6-digit code, so a forwarded link is useless to anyone else. After entering the code they can download the shared version (internal comments left out), upload Word or PDF files, send a message, and tick a box to confirm they agree to the version as shared. Their uploads become new versions from the other party, matched to the version you shared, with all the usual checks. When you create the link, <strong>In the browser they may</strong> sets whether they can suggest changes and comment, only comment, or neither; you can change it later on the card. In their editor every change is tracked, they cannot accept or reject changes, and they see only shared comments. They can save a private draft, which nobody on your side can see; you receive a new version when they press Send. Word always stays possible. Before you share an internal comment, the Comments card shows the exact text and who can see it.</p>
    <p><strong>What you see:</strong> the card lists every link with its state (Active, Expired, Withdrawn, Replaced, Locked or Contract closed) and how often it was opened, and shows their messages and agreements. The contract's legal owner (or, if there is none, the Legal group) is emailed whenever they upload, write, or agree.</p>
    <div class="callout callout-info">
        <strong>Built-in protections:</strong> codes expire after 10 minutes and are limited to 5 an hour; 20 wrong codes lock the link. Sending a newer link to the same person replaces the old one. You can withdraw a link at any time. Uploads stop once the contract is Ready for Signature, and every link stops working when the contract is executed, expired or terminated.
    </div>
</div>

<div class="doc-section" id="legal-nda">
    <h2>Self-Service NDAs <span class="new-badge">New in 3.1.0</span></h2>
    <p>Procurement, Cyber TPRM and Legal can invite another company to a mutual nondisclosure agreement (NDA) before it is a vendor. No vendor record and no account are needed. An administrator switches it on under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span> &rarr; <span class="field-label">Self-service NDAs</span>. The page opens from Contracts (CLM) with <span class="btn-label">NDAs</span>.</p>
    <h3>Publishing a template (Legal)</h3>
    <ol class="steps">
        <li>Give the person who signs for your company the <strong>Authorized Signers</strong> role.</li>
        <li>Add the recommended starting text, or your own Word file with the listed fields, for example <code>{{their_company}}</code>. Have your counsel review the text.</li>
        <li>Another person in Legal opens the Word file and publishes it. Nobody can publish a template they added.</li>
    </ol>
    <p>A published text never changes; add a new revision instead. <strong>Retire</strong> stops new invitations and lets open ones finish. <strong>Withdraw</strong> stops open ones at once, and nothing more goes out for signature on that text.</p>
    <h3>Inviting a company</h3>
    <p>Enter the contact's name and work email, choose the purpose and create the invitation. It is emailed, and the link is shown once to copy. It works for 14 days and only with the code we email to the contact. You see your own invitations; Legal sees all.</p>
    <h3>What the other company does</h3>
    <p>They confirm the code, enter the legal name and address of their company, read the agreement and accept it. If the contact signs for the company and nothing was changed, the NDA goes straight to signing. Accepting the text is not a signature: each signer gets a separate link and code. Before our signer can sign, they confirm the details the other company typed.</p>
    <p>Everything else goes to Legal first: a change, which they make in the browser or in Word, a question, or another signer. The same happens when an approval rule covers NDAs or a final review is required. A signed NDA is a contract like any other and can be linked to a vendor later.</p>
    <h3>A reusable link</h3>
    <p>An administrator can also switch on <span class="field-label">Reusable NDA link</span> under Features. Legal then creates one link on the NDAs page, for a website or an email signature. Any company can use it to ask for an NDA. The page shows no agreement and no names.</p>
    <p>The visitor enters their name, work email, company and the work email of the person they talk to at your company, and confirms the code we email. The request then waits on the NDAs page. Legal sees all requests; the person they named sees it too, if that person may send NDAs. Check that you know the company: only the email address is confirmed. <span class="btn-label">Send the invitation</span> starts a normal invitation, and <span class="btn-label">Dismiss, send nothing</span> closes the request. New requests are emailed to the named person, or to Legal, at most once an hour. Email has to be on. The number of requests for each mailbox, each network address and each day is limited, and requests nobody confirmed are deleted after two days, handled ones after 90 days.</p>
</div>

<div class="doc-section" id="employee-ndas">
    <h2>Employee NDAs <span class="new-badge">New in 3.1.0</span></h2>
    <p>HR can ask an employee to read and sign a confidentiality agreement on a private page. An administrator switches on <span class="field-label">Employee NDAs</span> under Admin &rarr; Features. Nobody can use it until someone has the group <strong>HR</strong> or <strong>Employment Legal</strong>, which are given on the user's account like any other group. Administrators and Legal do not get in automatically.</p>
    <p>Employment Legal adds the agreement text on the Employee NDAs page: a Word file of its own or the recommended starting text. It names the employer, the states the text may be used in, and what employees may do with it: ask questions only, also comment, or also propose changes. A second person in Employment Legal publishes it. <strong>Have your employment counsel review the text for every state you use.</strong> The recommended text is a starting point, not legal advice.</p>
    <ol class="steps">
        <li>HR sends the invitation by email.</li>
        <li>The employee confirms who they are with an emailed code or, when single sign-on is set up, with the company account. This gives no access to the rest of FairTPRM.</li>
        <li>The employee checks the name, job title and department and chooses the state they work in. Single sign-on fills in what it knows, and nothing stops when it sends nothing. HR sees what was changed.</li>
        <li>The employee reads the agreement, can download it, and signs by typing their name. Both sides get a sealed PDF with a certificate.</li>
    </ol>
    <p>A question, a comment or a proposed change stops signing until Employment Legal answers. HR sees that something is open, not what was written. When the text changes, the employee reads it again before signing. If no text covers the state, Employment Legal is told.</p>
    <p>The agreements are encrypted and appear nowhere else: not in Contracts, search, reports or the API. Nobody sees their own from the inside. In an emergency an administrator can ask for a few hours of read access with a written reason. Employment Legal is told at once, and every NDA that is opened is logged.</p>
</div>

<div class="doc-section" id="legal-clm-final-review">
    <h2>Final Review Before Signature</h2>
    <p>The <span class="field-label">Final review</span> card is the last check of the newest version before it goes out for agreement or signature. It needs AI review to be on. It looks for unresolved changes and comments, placeholders and drafting notes left in the text, playbook clauses that are missing or got worse, and amounts, dates, definitions, cross-references and party names that do not match each other. Legal can also skip it: open <strong>Skip the final review and send vN for signature as it is</strong>, give a reason, and the newest version is locked for signature. Tracked changes are accepted in a clean copy. Approvals that are required still apply, and the reason stays in the history.</p>
    <ol class="steps">
        <li>Run the final review on the newest version. It can take a few minutes.</li>
        <li>Work through the send-back list. Each item can be turned into tracked changes with <span class="btn-label">Draft the edits</span>.</li>
        <li>Upload or create a new version and run it again until the card says the version is ready.</li>
    </ol>
    <p>Under <span class="menu-label">CLM Settings</span> Legal can require a passing final review before Ready for Signature. It can still be skipped with a written reason, which goes to the activity log.</p>
    <h3>Editing in the browser</h3>
    <p>No Word license is needed. On the Versions card, <span class="btn-label">Edit in browser</span> opens the newest Word version in an editor on the page. Only people assigned to the contract can use it: its owners, people given edit rights, and people on its access list, and only while the contract can still be changed. The other party never gets this page: a secure link can give them an editor of their own (see Sharing a Contract with the Other Party). Track Changes is always on and cannot be turned off. <span class="btn-label">Save as new version</span> keeps every earlier version. During Intake and Drafting, any procurement member who can open the contract can use it too, and so can a procurement member who is asked to approve, until they decide.</p>
    <p>You can change text and formatting, add and resolve comments, and see the changes of the other party. Accept or reject changes on the contract page. Pictures, links, new tables, new lists and footnotes are not possible here; use Word for those. If someone adds a version while you edit, your save is refused and nothing is lost: choose File &gt; Create a Copy to keep your work. Your comments stay internal until you share them.</p>
    <h3>Timeline &amp; My CLM Tasks</h3>
    <p>Below a contract's title, <strong>Timeline</strong> shows each step with its date and how long it took, and who the contract waits on now: people on your team, the other party, or both. A profile picture is shown when the person has one. The other party never sees it. Above it, <strong>Next step</strong> names the one thing to do now, with a link to it; when someone else has to act first, it says who. The tabs below show one part of the contract at a time, and <strong>Show all</strong> shows the whole page. Wherever a person is chosen, type part of the name or email and pick from the list.</p>
    <p><strong>My CLM Tasks</strong> in the sidebar lists what waits for you in contracts: approvals, signatures, replies to review, next steps on contracts you own, and renewals to decide within 30 days. It works without email. Open a task to do it; it leaves the list when the work is done. People who manage contracts also see work that has no active owner. The number beside <span class="menu-label">Contracts (CLM)</span> in the menu shows how many contracts wait for your approval or review.</p>
</div>

<div class="doc-section" id="legal-clm-approval-rules">
    <h2>Approval Rules and Steps <span class="new-badge">New in 3.1.0</span></h2>
    <p>Approval rules say who must approve a contract before it can be signed. They are kept on the Contracts page under <span class="menu-label">CLM Settings</span> &rarr; <span class="menu-label">Approval rules</span> by the people who manage contracts. With no rules, Legal chooses the approvers on the <span class="field-label">Approvals</span> card of a contract, and approval is needed only once it has been asked for. Legal can also ask anyone by name, such as the business owner. Someone without a contract role gets access to that contract only, to read it in the browser and decide; auditors cannot be asked. That access ends when their approval task closes: they decide, the request is rejected or withdrawn, or a newer version is added. To keep someone on the contract, tick <span class="field-label">Keep the access this gives after the task closes</span> when you ask, or click <span class="btn-label">Keep access</span> on the Access card. The person who asked for approval gets an email with the outcome.</p>
    <p>A rule reads: contracts of <em>a type</em> (or any type) worth <em>at least an amount</em> (or any amount) need the approval of <em>one named person</em>, or of <em>any one member of a group</em>, at <em>a step</em> from 1 to 5.</p>
    <ol class="steps">
        <li>On the Approval rules card, under Add a rule, give the rule a <span class="field-label">Name</span>, then choose the <span class="field-label">Contract type</span>, the amount (<span class="field-label">Worth at least</span>) and its <span class="field-label">Currency</span>, the <span class="field-label">Step</span> and who approves (<span class="field-label">Approval from</span>: a person or a group). Then click <span class="btn-label">Add rule</span>.</li>
        <li>When someone asks for approval of a version, the form lists the rules that apply and who can answer for each. An approver must be named for every rule.</li>
        <li>Steps run in order. Approvers in the same step are asked together. A later step is asked, and can decide, only when the earlier step is done.</li>
        <li>When every step has approved, the version can be locked for signature.</li>
    </ol>
    <h3>What the rules guarantee</h3>
    <ul>
        <li><strong>A rule cannot be skipped.</strong> Without an approver for every rule the request is refused, the requester cannot answer for a rule, and withdrawing a package does not lift what a rule requires.</li>
        <li><strong>Unknown value counts as over the amount.</strong> A contract with no value, or with a value in another currency than the rule's, is treated as needing the approval.</li>
        <li><strong>Approval is tied to the terms.</strong> It covers the exact version and the contract's type, value and currency. When one of them changes, the package no longer counts and approval is asked for again. The same holds when the contract's vendor changes, or a new risk is recorded for that vendor.</li>
        <li><strong>Checked twice.</strong> The rules are checked when the version is locked for signature and again when it is sent for signature (built-in e-signature, DocuSign or Acrobat Sign), against the contract and the rules as they are at that moment.</li>
        <li><strong>Replacements keep their place.</strong> A replacement for an approver who left takes over the same step and rule.</li><li><strong>A different person per rule, if you want it.</strong> Someone who belongs to two groups can answer two rules. Turn on <span class="field-label">Every rule needs a different person</span> on the Approval rules card to stop that.</li>
    </ul>
    <p>Adding, switching off and deleting a rule is written to the audit log.</p>
</div>

<div class="doc-section" id="legal-contract-signature">
    <h2>Electronic Signature</h2>
    <p>When a contract is <strong>Ready for Signature</strong>, legal can send the locked version to everyone who signs, on our side and the other party's. Signers do not need an account. The one exception is a signer picked as an authorized signer, who signs in and confirms with their password. When the last person signs, FairTPRM adds a certificate of completion, seals the PDF and moves the contract to <strong>Executed</strong>.</p>
    <ol class="steps">
        <li>Move the contract to <span class="field-label">Ready for Signature</span>. This locks the version to be signed (it must have no tracked changes, comments or hidden text).</li>
        <li>In the <span class="field-label">Signatures</span> card, add each signer: name, email, and optionally title, company and side (ours or the other party). For our side you can pick an <a href="#legal-clm-signing-authorities">authorized signer</a> instead. Up to 10 signers.</li>
        <li>Choose whether they sign <strong>one after another</strong> in the order listed, or all at once; how many days the request stays open (1 to 60, default 30); and an optional message.</li>
        <li>Click <span class="btn-label">Send for signature</span>. Each signer whose turn it is gets an email with their own link. The links are also shown to you <strong>once</strong>, to copy if an email does not arrive.</li>
    </ol>
    <p><strong>Before sending,</strong> the app compares the PDF that is signed with the text of the Word file. Words that only one of them has, for example from a field or a list label, are listed above the Send button; check them and tick the box to send. Most contracts show no list.</p>
    <p><strong>A reminder</strong> appears in the Signatures card when insurance this contract requires is missing, too low or expired, or when the text still has made-up addresses such as name@company.example. You can still send. The final review lists made-up addresses too. A clean copy is locked only when it reads exactly like the version it was made from.</p>
    <h3>What a signer does</h3>
    <ol class="steps">
        <li><strong>Confirms it is them:</strong> opening the link asks for a 6-digit code, which is emailed to them. A forwarded link is useless without access to their mailbox.</li>
        <li><strong>Agrees to sign electronically:</strong> they read a short consent notice (electronic records and signatures, paper copy on request, how to withdraw) and tick a box.</li>
        <li><strong>Opens the document:</strong> the PDF to be signed opens in a new tab. They cannot sign before opening it.</li>
        <li><strong>Signs:</strong> they type their full name (and optionally their title) and tick a box confirming they intend to sign this document, identified by its fingerprint. They can also <strong>decline</strong>, with a reason.</li>
    </ol>
    <p>Everyone signs the same PDF. Its SHA-256 fingerprint is recorded when the request is sent and confirmed by each signer, so no one can sign a different file.</p>
    <h3>The executed copy</h3>
    <p>After the last signature, FairTPRM writes a <strong>Certificate of Completion</strong> listing each signer, their email, when they verified, consented, opened and signed, the name they typed, their IP address and browser, and the document fingerprint. The certificate is attached to the end of the agreement or kept as a separate document: the default is set under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>, and Legal can choose differently on a contract. The PDF is then sealed with a digital signature: any later change shows as invalid in the signature panel of a PDF reader. Signers and legal are emailed a link to the executed copy, and legal can download it, and the PDF that was sent, from the Signatures card.</p><p>If a recorded signed copy says that a certificate issuer is not in the list, Legal can check the certificates again after an update.</p>
    <p><strong>Optional trusted timestamp:</strong> an administrator can set a timestamp server (RFC 3161) under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>. Each executed copy then also carries a timestamp from that server, which proves when it was signed independently of this system. If the server cannot be reached, the signatures stand and legal can retry sealing from the Signatures card.</p>
    <h3>Where signatures go in the document</h3>
    <p>Signature tags already in the document are found and used. To place fields yourself, open <span class="field-label">Place signature fields</span> on a contract that is Ready for Signature and drag Signature, Initials, Name, Title, Date signed, Company or Email onto the page for each signer. Signer 1 is row 1 of the signer list. Anyone without a field signs on a signature page added after the document.</p>
    <h3>Signed somewhere else</h3>
    <p>For a contract signed on paper or with another service, use <span class="field-label">Record as signed elsewhere</span> on the Signatures card and upload the executed PDF exactly as it was delivered. Its digital signatures are checked, the contract becomes Executed and the copy is filed with the vendor.</p>
    <h3>Tracking and changes</h3>
    <p>The Signatures card shows each signer's step (invited, opened the link, verified, agreed, opened the document, signed, declined, locked). Legal is emailed when someone signs, declines, or locks their link. Legal can send a signer a new link (the old one stops working and a locked link is unlocked) or withdraw the whole request with a reason. Moving the contract out of Ready for Signature withdraws an open request automatically. A declined, withdrawn or expired request can be replaced by a new one.</p>
    <div class="callout callout-info">
        <strong>Built-in protections:</strong> only the people who manage contracts can send, resend or withdraw. That is Legal, plus administrators under the Small team access policy. Links are stored only as fingerprints. Codes expire after 10 minutes and are limited to 5 an hour; 20 wrong codes lock the link. Every step (sent, code requested, verified, consent, document opened, signed, declined, withdrawn, completed, downloaded) is recorded in the contract's tamper-evident activity log.
    </div>
    <div class="callout callout-warning">
        <strong>About the legal standing:</strong> this is a simple electronic signature as recognized by the U.S. ESIGN Act and UETA and by eIDAS in the EU. Some documents (for example certain real estate, family or notarized documents, or contracts that require a qualified electronic signature) cannot be signed this way. Check with your counsel when in doubt.
    </div>
</div>

<div class="doc-section" id="legal-clm-signing-authorities">
    <h2>Authorized Signers and Pending Signatures</h2>
    <p>An <strong>authorized signer</strong> signs contracts for your company inside the app, without email links. The group exists only while CLM is on.</p>
    <h3>Setting it up</h3>
    <ol class="steps">
        <li>An administrator adds the person to the <strong>Authorized Signers</strong> group under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> with the <span class="btn-label">Groups</span> button.</li>
        <li>When Legal sends a contract for signature, they pick the person in the <span class="field-label">Authorized signer</span> list of a signer on our side.</li>
    </ol>
    <h3>Signing a contract</h3>
    <ol class="steps">
        <li>You get an email, and <span class="menu-label">Pending Signatures</span> at the top of your sidebar shows a count. Open it.</li>
        <li>The first time, click <span class="btn-label">Set up my signature</span>: type it, draw it or upload an image. It is stored encrypted and placed in each contract you sign.</li>
        <li>Click <span class="btn-label">Review and sign</span>, then open and read the document. You cannot sign before you open it.</li>
        <li>Enter your password, and your authenticator code if you use one, then click <span class="btn-label">Sign the contract</span>. You can also decline.</li>
    </ol>
    <p>You see only the contracts you were assigned. Repeated wrong passwords lock the request; Legal can send it again.</p>
    <p><strong>Contracts you signed</strong> lists every contract you signed in the app. Open the final copy there; until everyone has signed, you get the document you signed. Each time you open one, it is noted in the activity log of the contract.</p>
</div>

<div class="doc-section" id="legal-clm-docusign">
    <h2>DocuSign Connector <span class="new-badge">New in 3.1.0</span></h2>
    <p>The version locked for signature can be sent through your own DocuSign account instead of the built-in e-signature. Sending uses the same checks, the same locked version and exactly the same PDF. Signers get DocuSign's own email and sign there. When the envelope is completed, FairTPRM downloads the combined PDF (documents and certificate of completion), keeps it byte for byte, checks it like any signed copy, files it with the vendor and moves the contract to <strong>Executed</strong>.</p>
    <h3>Connecting your DocuSign account</h3>
    <p>An administrator does this once, on the Contracts page under <span class="menu-label">CLM Settings</span> &rarr; <span class="menu-label">DocuSign</span>. You need a DocuSign account with API access; a free developer account is enough for a trial.</p>
    <ol class="steps">
        <li><strong>Create an app.</strong> In DocuSign, open <span class="menu-label">Apps and Keys</span> and add an app. If DocuSign asks for the kind of integration, choose the one for an integration your own organization uses (shown as <em>Private custom integration</em>), not a partner or reseller type. Copy the app's <strong>integration key</strong>.</li>
        <li><strong>Add a key pair.</strong> In the app, under Service Integration, generate an RSA key pair and copy the <strong>private key</strong> at once: DocuSign shows it only one time. No secret key is needed.</li>
        <li><strong>Add a redirect URI.</strong> In the app, add the address of your CLM Settings page (shown on the DocuSign card) as a redirect URI. It is used only for the consent step below.</li>
        <li><strong>Find the user ID.</strong> On the Apps and Keys page, copy the <strong>User ID</strong> of the DocuSign user the contracts are sent as.</li>
        <li><strong>Enter the values.</strong> On the DocuSign card, tick <span class="field-label">Use DocuSign for signatures</span>, choose the <span class="field-label">Environment</span> (Developer (demo) or Production), enter the <span class="field-label">Integration key</span>, the <span class="field-label">User ID of the sender</span> and the <span class="field-label">RSA private key of the integration key</span>, and click <span class="btn-label">Save and test</span>. The connection is tested at once.</li>
        <li><strong>Grant consent once.</strong> The first test answers that consent is required. Click <span class="btn-label">Open the DocuSign consent page</span>, sign in as that DocuSign user (or as a DocuSign administrator) and accept. You come back to CLM Settings, which tests the connection again and shows the result.</li>
    </ol>
    <p>The private key, the Connect key and the access token are stored encrypted and are never shown again. The server must be able to reach <code>account.docusign.com</code> (production) or <code>account-d.docusign.com</code> (developer) and <code>*.docusign.net</code> over HTTPS.</p>
    <h3>Optional: status messages from DocuSign (Connect)</h3>
    <p>Without this, a scheduled job (<span class="field-label">CLM DocuSign Status</span>, every 15 minutes) reads each open envelope. With it, DocuSign tells FairTPRM about a signature within seconds. Your FairTPRM address must be reachable from the internet over HTTPS.</p>
    <ol class="steps">
        <li>In DocuSign, open the admin pages, then <span class="menu-label">Integrations</span> &rarr; <span class="menu-label">Connect</span> &rarr; <span class="menu-label">Connect Keys</span>, and add a secret key. Copy it at once.</li>
        <li>On the DocuSign card, enter it as the <span class="field-label">Connect HMAC key</span> and tick <span class="field-label">Receive status messages from DocuSign (Connect)</span>.</li>
    </ol>
    <p>No Connect configuration is needed in DocuSign: each envelope carries the address to notify. A message is accepted only when its HMAC-SHA256 signature matches the stored key, a repeated message is handled once, and nothing in a message is believed: it only makes FairTPRM read that envelope from DocuSign.</p>
    <h3>Sending and following an envelope</h3>
    <ol class="steps">
        <li>Lock the version for signature and add the signers, as for the built-in e-signature.</li>
        <li>Under <span class="field-label">Send with</span>, choose <strong>DocuSign</strong>, then click <span class="btn-label">Send for signature</span>. Signature fields come from the signature spots in the document; a signer without one gets a field at the foot of the last page. Signers sign in order or all at once, and the envelope expires after the number of days you chose.</li>
        <li>The Signatures card shows the envelope's status. Legal can read the status on request or void the envelope with a reason. A status can be read again after one minute.</li>
    </ol>
    <ul>
        <li>No envelope is sent twice: when an answer from DocuSign is lost, the envelope is looked up before anything is sent again.</li>
        <li>Declined, voided and expired envelopes close with the reason and leave the contract ready to be sent again.</li>
        <li>While an envelope is out, the contract cannot be unlocked, sent again or recorded as signed elsewhere. Void the envelope first.</li>
    </ul>
    <div class="callout callout-warning">
        <strong>Limits of this version:</strong> one PDF per envelope, no embedded signing, and no DocuSign templates. Moving from a developer account to production follows DocuSign's own go-live review of the app.
    </div>
    <p>DocuSign is a trademark of Docusign, Inc. FairTPRM is not affiliated with or endorsed by Docusign, Inc.</p>
</div>

<div class="doc-section" id="legal-clm-acrobat-sign">
    <h2>Adobe Acrobat Sign Connector <span class="new-badge">New in 3.1.0</span></h2>
    <p>The locked version can also be sent through your own Acrobat Sign account. It works like the DocuSign connector: the same checks, the same PDF, and the signed copy with its audit report comes back into the contract, which becomes <strong>Executed</strong>. Only the sender needs an Acrobat Sign license.</p>
    <h3>Connecting your account (administrators)</h3>
    <ol class="steps">
        <li>In Acrobat Sign, open the API applications of your account and create an application for your own account (domain: Customer).</li>
        <li>On the <span class="field-label">Adobe Acrobat Sign</span> card in <span class="menu-label">CLM Settings</span>, copy the redirect address and enter it in the application's OAuth settings. Switch on the scopes the card lists, each with the modifier "self".</li>
        <li>Enter the <span class="field-label">Application ID (client ID)</span> and the <span class="field-label">Client secret</span> on the card, tick <span class="field-label">Use Acrobat Sign for contract signatures</span> and save.</li>
        <li>Click <span class="btn-label">Connect to Acrobat Sign</span>, sign in as the user the contracts are sent as, and allow the application.</li>
    </ol>
    <div class="callout callout-info">
        <strong>The sign-in page reports an invalid request?</strong> Your account may live on its own address. Copy the address shown in your browser when you are signed in to Acrobat Sign, for example <code>secure.na4.adobesign.com</code>, into <span class="field-label">Account sign-in address (optional)</span>, save, and connect again.
    </div>
    <h3>Sending and following an agreement</h3>
    <ol class="steps">
        <li>Lock the version for signature, add the signers and choose <strong>Acrobat Sign</strong> under <span class="field-label">Send with</span>.</li>
        <li>Signers get Acrobat Sign's own email and sign there. The job <span class="field-label">CLM Acrobat Sign Status</span> reads the status every 15 minutes, or within a minute when you switch on status messages (webhook) on the card.</li>
        <li>A declined, cancelled or expired agreement closes and leaves the contract ready to send again. Legal can cancel an agreement with a reason.</li>
    </ol>
    <p>Adobe and Acrobat Sign are trademarks of Adobe. FairTPRM is not affiliated with, endorsed by or sponsored by Adobe.</p>
</div>

<div class="doc-section" id="legal-clm-execution-evidence">
    <h2>Execution Evidence and Corrections <span class="new-badge">New in 3.1.0</span></h2>
    <p>The <span class="field-label">Execution evidence</span> card on a contract shows how the contract was signed and how well that is proven: sealed by the built-in e-signature, a signed copy whose signature was verified, a copy accepted with a written reason, or no copy on record. Legal can put the record right after the fact. The stored file is never changed, and every action is written to the activity log and the audit log with the old and new values.</p>
    <h3>Record the signed copy later</h3>
    <p>An executed or expired contract with no signed copy on record (executed before evidence was kept, or marked executed with a reason) can take the PDF once it is found. The file gets the same signature check as any copy signed elsewhere, becomes the evidence in force and is filed with the vendor. The contract's status and dates do not change.</p>
    <h3>Correct the details</h3>
    <p>The signing date, the signers and the reference typed in with a copy signed elsewhere can be corrected, with a reason.</p>
    <h3>Rescind a wrong record</h3>
    <p>When the record itself is wrong (wrong file, wrong contract, a signature without authority):</p>
    <ol class="steps">
        <li>One Legal user asks for the rescission and gives the reason.</li>
        <li>A <strong>second</strong> Legal user confirms it. The person who asked cannot confirm their own request; the request can also be dropped.</li>
        <li>An executed contract goes back to <strong>Negotiation</strong>, unlocked. An expired or terminated contract keeps its status.</li>
    </ol>
    <p>The file stays on record, marked as no longer the executed copy, and the card keeps showing who rescinded it and why. A correct copy can be recorded afterwards.</p>
    <div class="callout callout-info">
        <strong>About signature checks:</strong> a signed PDF is checked for an intact digital signature and for changes made after signing. Validation data that a signing service adds after its signature (certificates and revocation answers, as in a DocuSign PDF) is not a change. A signature that is intact but issued by a certificate authority this server does not know is shown as valid but not trusted.
    </div>
</div>

<div class="doc-section" id="legal-clm-renewals">
    <h2>Renewals, Notices and Notice Letters</h2>
    <p>The <span class="field-label">Renewal and notice</span> card on a contract works out the last day to give notice from the expiration date and the notice period.</p>
    <table class="doc-table">
        <tr><th>Renewal type</th><th>What happens at the end date</th></tr>
        <tr><td><strong>Fixed term</strong></td><td>The contract expires</td></tr>
        <tr><td><strong>Renews automatically</strong></td><td>The contract rolls to its next term, unless a notice ending it was sent in time</td></tr>
        <tr><td><strong>Evergreen</strong></td><td>There is no end date; it runs until someone gives notice</td></tr>
    </table>
    <h3>Deciding in time</h3>
    <ol class="steps">
        <li>Open <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contracts (CLM)</span> and choose the <span class="field-label">Renewals</span> tab. It lists signed contracts with a deadline in the next 120 days, soonest first.</li>
        <li>Open the contract and record the decision: <span class="field-label">Renew</span>, <span class="field-label">Renegotiate</span> or <span class="field-label">Terminate</span>. Only Legal can record Terminate.</li>
        <li>If the contract must end, send the notice and make sure it is recorded, as described below.</li>
    </ol>
    <p>The owners and the requester are emailed 120, 90, 60, 30, 14, 7 and 1 day before a notice deadline or an expiration. The days, and the groups that are told as well, are set under <span class="menu-label">CLM Settings</span> &rarr; <span class="menu-label">Renewal alerts</span>. The daily job <strong>CLM Renewals</strong> sends the alerts and rolls contracts to their next term.</p>
    <div class="callout callout-warning">
        <strong>Terminate alone does not end an auto-renewing contract.</strong> It ends only when a notice sent by the deadline is on record. Without one, the contract is held as Executed and the owners are told, so that Legal can settle it.
    </div>
    <h3>Notice letters</h3>
    <p>On an executed contract, Legal can click <span class="btn-label">Draft a notice letter</span> for a non-renewal, a termination or a renegotiation, edit the text, and then choose how it goes out:</p>
    <ul>
        <li><strong>Email it from the app.</strong> The letter is sent as a PDF and the notice is recorded with the PDF as proof.</li>
        <li><strong>Send it yourself,</strong> then record who it went to, when and how.</li>
        <li><strong>Hand it to Procurement.</strong> They send it from their own mailbox and record it.</li>
    </ul>
    <h3>Notices sent</h3>
    <p>The <span class="field-label">Notices sent</span> list keeps every notice with the date, the method, the recipient and proof, and says whether it was on time. A wrong record is voided with a reason, never deleted.</p>
</div>

<div class="doc-section" id="legal-clm-insurance">
    <h2>Certificates of Insurance (COI)</h2>
    <p>The <span class="field-label">Insurance</span> card on a contract compares the cover the contract requires with the vendor's certificate of insurance. A certificate of insurance filed by hand on the vendor's Documents tab appears in Cyber To-Do and in the certificate reminders; its limits are not compared with the contract.</p>
    <ol class="steps">
        <li>On the card, open <span class="field-label">Insurance this contract requires</span> and enter the minimum limit for cyber, general, professional (E&amp;O) and umbrella liability. Leave blank what is not required.</li>
        <li>Click <span class="btn-label">Ask the vendor for a certificate of insurance</span>. The vendor gets a short form, uploads the certificate and enters its limits and dates.</li>
        <li>The certificate is filed in the vendor's documents. The card shows what is met, missing, too low or expired. When the AI platform is on, it reads the certificate as well; where the two differ, the lower limit counts.</li>
    </ol>
    <p>The certificate in force today is the one that counts. One that starts later is shown as also on file. The job <strong>COI Expiry Reminders</strong> asks the vendor for a new certificate 30 days before the old one ends and emails the people set under <span class="menu-label">CLM Settings</span>.</p>
</div>

<div class="doc-section" id="legal-clm-terms">
    <h2>Effective Terms and Related Agreements <span class="new-badge">New in 3.1.0</span></h2>
    <p>A master agreement, an order and an amendment can each say something different about the same thing, for example how fast an incident must be reported. The <span class="field-label">Effective terms</span> card answers which one governs this contract on a day you choose, and quotes the passage.</p>
    <ol class="steps">
        <li><strong>Record a term.</strong> Legal chooses the term (incident notice, breach notice, data deletion, notice period, payment terms, liability cap, cyber insurance, availability, audit rights or governing law), enters the value, the section and the quoted passage.</li>
        <li><strong>Confirm it.</strong> A term counts only after a Legal user confirms it, and only when the agreement is signed.</li>
        <li><strong>Record how agreements relate.</strong> Say that this agreement amends, supersedes, incorporates, renews or applies to another one. One term replaces another only when such a relation says so; otherwise the card shows a conflict instead of guessing.</li>
    </ol>
    <p>The simple parent link (<span class="field-label">Part of (parent agreement)</span>) under Renewal and notice is for navigation, for example from an order to its master agreement.</p>
</div>

<div class="doc-section" id="legal-clm-obligations">
    <h2>Obligations after signature <span class="new-badge">New in 3.1.0</span></h2>
    <p>A signed contract asks people to do things: send an audit report every year, tell us about an incident within 48 hours, delete data after the end. The Obligations card on the Terms tab of a signed contract records who has to do what and by when, with the passage it comes from. Legal adds an obligation by hand, or lets the AI read the newest version and propose what it finds. Nothing counts until Legal has checked it, chosen an owner and confirmed it.</p>
    <ul>
        <li><strong>On one date</strong> or <strong>again and again</strong> (every so many months). A series that starts on the 31st uses the last day of shorter months.</li>
        <li><strong>After an event</strong>, for example 48 hours after an incident. Legal records the event with a reference and the time we learned of it. If nobody knows the time yet, the obligation asks for it and shows no due date. The time can also come from the effective terms, so an amendment changes the due time of open work by itself.</li>
        <li>Hours are real hours, also when the clocks change. Business days leave out weekends and the holidays listed under Contracts &rarr; Settings.</li>
    </ul>
    <p>The owner finds the obligation under <strong>My CLM Tasks</strong> and reports it as done, with a document as proof when that is asked for. The owner needs no access to the contract: they see only the title, the date and the name of the contract. On a restricted contract only somebody who can open it can be named. When the owner's account is no longer active, the backup takes over; without a backup, Legal is told.</p>
    <p>Somebody in Legal who did not send the proof accepts or refuses it. Work that was done in time stays in time, also when it is checked later. Legal can do without one date until a day, with a reason; after that day it is open again. A change closes the old rule and starts a new one: what is done or overdue stays as it is. When the contract ends, only obligations marked as still owed go on.</p>
    <p><strong>Legal &rarr; Obligations</strong> lists the obligations of all contracts you may open, with a CSV export. An hourly job sends each reminder once: before the due date, when it is overdue, and when proof waits for a check. The API gives the dates at <code>GET /contracts/{id}/obligations</code>.</p>
</div>

<div class="doc-section" id="legal-clm-credits">
    <h2>Service credits for downtime <span class="new-badge">New in 3.1.0</span></h2>
    <p>Some contracts promise that a service is up for a certain part of each month, and give money back when it is not. The Service credits card on the Terms tab of a signed contract records that promise: the uptime, the credit steps, the fee, the limits, the days to claim, and the passage it comes from. Legal adds and confirms it. New terms apply from the month you enter; closed months keep the terms they were closed under.</p>
    <ul>
        <li><strong>Record downtime.</strong> The owner of the service enters each outage with start, end and a reference, or imports a CSV file. Outages that overlap are counted once, and the same reference counts once. Time that the contract leaves out, such as announced maintenance, is recorded as "does not count" with a reason.</li>
        <li><strong>Close the month.</strong> When a month is over, the owner states that its record is complete and closes it. Only then the uptime and the credit are worked out. A month nobody could measure is closed as "not measured"; it never counts as 100 percent.</li>
        <li><strong>Claim and book.</strong> Legal or Procurement records the claim, the answer, and what was received, each with a reference. An amount counts as received only when it is booked, and nobody can book more than is owed. A booking is never changed: a receipt that was taken back and a correction are bookings of their own.</li>
    </ul>
    <p>The owner needs no access to the contract: they see the service, the target and the downtime, but no amount and no passage. A closed month can be opened again with a reason, as long as nothing was claimed or booked. Months are closed and money is booked only under your own name, not while you are signed in as somebody else.</p>
    <p>When the contract gives a further right after several missed months, Legal gets a task to look at it. The product ends no contract and sends no claim by itself, and no score or risk figure changes.</p>
    <p><strong>Legal &rarr; Service credits</strong> lists what is still owed, claimed and received in each currency for all contracts you may open, with a CSV export. An hourly job sends each reminder once: a month to close, a credit to claim, and the last seven days to claim it. The API gives the figures at <code>GET /contracts/{id}/service-credits</code>.</p>
</div>

<div class="doc-section" id="legal-clm-library">
    <h2>Templates and approved clauses <span class="new-badge">New in 3.1.0</span></h2>
    <p><strong>Legal &rarr; Templates and clauses</strong> holds the texts Legal has approved: templates of whole contracts, and single clauses. One person in Legal adds a text as a draft, and a second person reads it and publishes it. A published text never changes. A new revision takes its place, and the page shows which contracts used which revision.</p>
    <ul>
        <li><strong>Add a template.</strong> Upload a clean Word file for one type of contract and write a field as <code>{{name}}</code> where something has to be filled in. The names of both companies, the title, the dates and the value come from the contract record. Every other field is asked for, with a label that Legal can change while the text is a draft.</li>
        <li><strong>Start a contract from a template.</strong> On a contract in Intake or Drafting that has no version yet, choose "Start from a template" on the Versions card, fill in the fields and read the finished text. Only the text you have read is saved, as version 1.</li>
        <li><strong>Add an approved clause.</strong> Once the contract has a Word version, "Add an approved clause" puts the clause in word for word, as a tracked change in a new version. Give the number of the paragraph it comes after, or leave the box empty to put it before the signatures.</li>
    </ul>
    <p>Anybody who may add a version to a contract can use the published texts for its type. The text can be changed afterwards like any other, so every contract still goes through the normal reviews and approvals. The activity log names the text and its revision.</p>
    <p>Legal can retire a text, so that nobody can choose it any more, or withdraw it with a reason when it should not have been used. Contracts that have it stay as they are: open the list of contracts under the text and check them.</p>
</div>

<div class="doc-section" id="legal-clm-term-search">
    <h2>Search contracts by term <span class="new-badge">New in 3.1.0</span></h2>
    <p><strong>Legal &rarr; Search by term</strong> answers questions about all signed contracts at once, such as who has to tell us about a security incident within 48 hours. Choose a term, then a condition such as "at most 48", and who must do it. The search uses the terms that Legal has recorded and confirmed on the contract page. It does not read the documents, and it does not search obligations.</p>
    <ul>
        <li><strong>Matches.</strong> The term that governs the contract today meets the search. An order without a term of its own is answered by its master agreement, and an amendment replaces what it amends, exactly as on the Effective terms card.</li>
        <li><strong>To check by hand.</strong> The record does not settle the question: different statements with nothing that says which one governs, a restricted agreement you cannot open, an amount in another currency, or nobody named as responsible.</li>
        <li><strong>No confirmed term.</strong> Nothing confirmed is on record. Read this list as work to do, not as a "no".</li>
    </ul>
    <p>The search covers contracts in force. Tick the box to include contracts that have ended. You only see contracts you may open. "CSV" exports the list you are looking at, with the quoted passage and where it is, and the export is written to the audit log.</p>
</div>

<div class="doc-section" id="legal-clm-access">
    <h2>Contract Access Policy <span class="new-badge">New in 3.1.0</span></h2>
    <p>One policy decides who may read, review and manage contracts. Every page, list, file download, dashboard figure, email and API call asks the same policy, so a person never sees in one place what they are refused in another. Set it on the Contracts page under <span class="menu-label">CLM Settings</span> &rarr; <span class="menu-label">Access policy</span>.</p>
    <table class="doc-table">
        <tr><th>Setting</th><th>Who can do what</th></tr>
        <tr><td><strong>Small team</strong> (default)</td><td>Administrators and Legal manage contracts. Cyber TPRM reads and comments. Procurement works on intake and drafting and reads the rest.</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>Duties are separated. Only Legal manages contracts. Cyber TPRM reads and comments. Procurement works on intake and drafting. Auditors read. An administrator account has no access to contracts of its own. A version can be locked for signature only after an approval package was approved.</td></tr>
    </table>
    <p>Before you change the setting, the page shows what the change means for each person. <strong>Tightening</strong> the policy applies at once. <strong>Loosening</strong> it is only proposed: it takes effect when a second person from the Legal group confirms it. The policy revision in force is written to the activity log each time a version is locked for signature.</p>
    <h3>Restricted contracts</h3>
    <p>A contract can be restricted to its legal owner and a named access list, with a reason. For everyone else the contract is left out everywhere: lists, counts, the renewals view, linked agreements, the dashboard, name suggestions, renewal and insurance emails, file downloads and the API (an API token never reaches a restricted contract). Opening its address shows a notice that names nothing.</p>
    <ul>
        <li>Approvers, delegates and the person handed a notice letter are added to the access list automatically.</li>
        <li>The last person who manages the contract cannot be removed from the list.</li>
        <li>A person without a contracts role can be added to read one contract only.</li>
        <li>A signed, restricted contract leaves one line on the vendor's <strong>Documents</strong> tab with its type and its dates: no name and no file. That way colleagues know it exists and can ask to read it.</li>
    </ul>
    <h3>Temporary read access</h3>
    <p>There are two ways to let one person read one contract until a date, at most 30 days away:</p>
    <ul>
        <li><strong>Asked for:</strong> on the vendor's <strong>Documents</strong> tab, a person clicks the line of a restricted contract and writes why they need it. The legal owner and the access list are emailed, and give or decline access on the contract's <span class="field-label">Access</span> card.</li>
        <li><strong>Given:</strong> Legal, Procurement or an administrator opens the <span class="field-label">Access</span> card of a contract they can read themselves, picks the person, the end date and a reason, and clicks <span class="btn-label">Give read access</span>.</li>
    </ul>
    <p>The person can read and download, and change nothing. The access cannot be passed on. It ends by itself, or earlier with <span class="btn-label">End now</span>.</p>
    <h3>Exceptional access</h3>
    <p>Only a super administrator can open a contract they are not allowed to see, and only by giving a written reason. This does not work while an administrator acts as another user. The access:</p>
    <ul>
        <li>ends by itself after a set number of hours (4 by default; 1 to 24, set on the Access policy card);</li>
        <li>is written to the contract's activity log and to the audit log;</li>
        <li>is reported by email to the legal owner and the access list;</li>
        <li>stays on a review list until a second person has reviewed it;</li>
        <li>gives reading rights only, for someone whose role does not manage contracts.</li>
    </ul>
    <div class="callout callout-info">
        <strong>Good to know:</strong> the dashboard keeps its cached figures apart for each audience, so a count never reveals that a restricted contract exists.
    </div>
</div>

<div class="doc-section" id="legal-clm-account-changes">
    <h2>Contract Duties When an Account Changes <span class="new-badge">New in 3.1.0</span></h2>
    <p>When an account is deactivated or deleted (through SCIM, by an administrator, or by a scheduled action), or loses the role a duty needs, FairTPRM takes care of that person's contract duties. A daily check catches changes made anywhere else. <strong>Nothing is reassigned automatically:</strong> a person from Legal decides who takes over.</p>
    <table class="doc-table">
        <tr><th>The person was</th><th>What happens</th></tr>
        <tr><td>An approver with a pending approval</td><td>The approval is released. The approval package stays open and the contract cannot be locked for signature until Legal names a replacement or withdraws the package. Decisions already made stay on the record, and the replacement sees them.</td></tr>
        <tr><td>The legal owner or procurement owner of an open contract</td><td>The contract goes to a queue on the contracts list. Legal names the successor on the contract page.</td></tr>
        <tr><td>A signer who still owes an in-app signature</td><td>The signature goes to the same queue. A signer is never replaced by the system.</td></tr>
        <tr><td>Holding edit rights, an access list entry, a notice letter, or a proposed policy change</td><td>These are taken back.</td></tr>
    </table>
    <p>An identity provider often reports the same change more than once: a repeated report creates no second task. Activating the account again restores nothing; duties are assigned again by a person. Every step is written to the contract's activity log and the audit log, and the people who manage contracts get one email per change.</p>
</div>

<div class="doc-section" id="legal-clm-import">
    <h2>Importing Executed Contracts <span class="new-badge">New in 3.1.0</span></h2>
    <p>Bring contracts that were signed elsewhere into CLM in one go. The people who manage contracts can import.</p>
    <ol class="steps">
        <li>On the Contracts page click <span class="menu-label">Import executed contracts</span>, then <span class="btn-label">Download the template (ZIP)</span>. It holds an example <code>contracts.csv</code>, a README that explains every column, and two sample PDFs.</li>
        <li>Fill in <code>contracts.csv</code>, add your PDF files, and upload the ZIP. You can also upload only the CSV when its file column holds https links.</li>
        <li>Click <span class="btn-label">Check the file</span>. The preview shows each row with the vendor it was matched to, the check of its digital signature, and anything to fix. Nothing has been created yet. When the AI platform is on, <span class="btn-label">Auto Attribution</span> can propose vendors for rows without a match.</li>
        <li>Tick the confirmation and import the ready rows. This runs in the background.</li>
        <li>Imported contracts arrive <strong>inactive</strong>: only you and administrators see them. Check them, then activate the ones you want to keep. Until then you can delete them at once.</li>
    </ol>
    <p>Every contract needs a start date and an end date; only an evergreen contract has no end date. Dates can be written in several ways, such as 2027-01-31, 1/31/2027 or Jan 31, 2027. For dates such as 3/4/2027, choose month first or day first when you upload. Nothing else is guessed either: when the currency, renewal type, status, access or date signed is missing, the preview asks you, and the row waits until you answer.</p>
    <p>Importing the same file again skips every contract that is already there.</p>
</div>

<div class="doc-section" id="legal-clm-delete">
    <h2>Deleting a Contract <span class="new-badge">New in 3.1.0</span></h2>
    <p>Deleting removes a contract with its files, versions, comments and history, and cannot be undone. That is why an active contract takes two people:</p>
    <ul>
        <li>When Legal asks, an administrator decides.</li>
        <li>When an administrator asks, the contract's legal owner or someone in Legal decides.</li>
        <li>A super administrator can delete a contract alone, with a reason.</li>
    </ul>
    <p>The request needs a reason and ends after 14 days without a decision. The second person can turn it down with a note, and the person who asked can withdraw it. A contract with other contracts under it cannot be deleted until those are moved or removed. A permanent deletion record is kept, and the signed copy stays in the vendor's documents.</p>
    <p><strong>Legal hold:</strong> on the contract page, someone who manages contracts can place a hold with the matter and a reason. While a contract is on hold nobody can delete it, its signed copies in the vendor's documents, or the vendor, not even a super administrator. A different person, in Legal or an administrator, releases the hold with a reason. The person who released a hold cannot be the one who deletes the contract. A contract on hold for several matters stays protected until every hold is released. If a contract on hold is made restricted, its copy leaves the vendor's documents as usual; the signed copy stays with the contract. The vendor of a held contract cannot be changed.</p>
</div>

<div class="doc-section" id="legal-clm-settings">
    <h2>CLM Settings at a Glance</h2>
    <p>Open <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contracts (CLM)</span> &rarr; <span class="menu-label">CLM Settings</span>, or <span class="menu-label">Admin</span> &rarr; <span class="menu-label">CLM settings</span>. The switch for the module itself, AI review, the certificate and the timestamp server are under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>.</p>
    <table class="doc-table">
        <tr><th>Card</th><th>What it controls</th></tr>
        <tr><td><strong>Access policy</strong></td><td>Who reads, reviews and manages contracts. See <a href="#legal-clm-access">Contract Access Policy</a></td></tr>
        <tr><td><strong>Approval rules</strong></td><td>Who must approve, by contract type and value. See <a href="#legal-clm-approval-rules">Approval Rules and Steps</a></td></tr>
        <tr><td><strong>Renewal alerts</strong></td><td>When alerts are sent, who else is told, and the default renewal term</td></tr>
        <tr><td><strong>Certificate of insurance emails</strong></td><td>Who is emailed when a vendor's certificate is about to expire</td></tr>
        <tr><td><strong>Final review</strong></td><td>Whether a passing final review is needed before Ready for Signature</td></tr>
        <tr><td><strong>Microsoft 365</strong></td><td>The connection for Word for the web. See <a href="#legal-clm-word">Editing Together in Word for the Web</a></td></tr>
        <tr><td><strong>DocuSign</strong></td><td>See <a href="#legal-clm-docusign">DocuSign Connector</a></td></tr>
        <tr><td><strong>Adobe Acrobat Sign</strong></td><td>See <a href="#legal-clm-acrobat-sign">Adobe Acrobat Sign Connector</a></td></tr>
    </table>
</div>


<!-- ================================================================
     ADMIN PORTAL
     ================================================================ -->
<div class="doc-section" id="admin-pages">
    <h2>Finding Your Way in the Admin Portal</h2>
    <p>Click <span class="menu-label">Administration</span> in the sidebar, or <span class="btn-label">Admin</span> in the top bar. The page opens on <span class="menu-label">All settings</span>, where every settings page is grouped by area. The line at the top of each page (Settings &rsaquo; Area &rsaquo; Page) shows where you are. In this guide, <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span> means: open Administration, then Email Settings.</p>
    <table class="doc-table">
        <tr><th>Area</th><th>Pages</th></tr>
        <tr><td><strong>Platform</strong></td><td><strong>General</strong> (name, branding, languages, time zone, sign-in limits), <strong>Features</strong> (CCPA and CLM switches), <strong>Email Settings</strong>, <strong>Scheduler</strong> (automated jobs), <strong>Lockdown</strong> (web firewall and rate limits), <strong>Database Backup</strong> *, <strong>SQL Updates</strong>, <strong>Activity Log</strong>, <strong>Version</strong></td></tr>
        <tr><td><strong>Identity and access</strong></td><td><strong>Users</strong>, <strong>ACL Groups</strong>, <strong>Departed users</strong>, <strong>SAML SSO</strong> *, <strong>RESTful API</strong> (API tokens and documentation), <strong>Embed tokens</strong></td></tr>
        <tr><td><strong>Vendor risk</strong></td><td><strong>Workflow Rules</strong>, <strong>Template Builder</strong>, <strong>Field Reference</strong>, <strong>Risk scoring</strong>, <strong>FAIR Defaults</strong> (breach costs and loss caps)</td></tr>
        <tr><td><strong>Monitoring and integrations</strong></td><td><strong>SRS</strong> (rating sources), <strong>Shadow SaaS</strong> (Grip, Hero, Zscaler), <strong>AI Integration</strong>, <strong>open-ctem</strong></td></tr>
        <tr><td><strong>Legal</strong></td><td><strong>CLM settings</strong></td></tr>
    </table>
    <p>* Super administrators only. Cyber TPRM users who are not administrators can open Workflow Rules, Template Builder and Field Reference.</p>
</div>

<div class="doc-section" id="admin-general">
    <h2>Admin Portal: General Settings</h2>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span> holds the company name, the platform address, the session timeout, the number of failed sign-ins before an account is locked, how long the activity log is kept, the time zone, the <a href="#language">languages</a> and the <a href="#admin-branding">branding</a>. Click <span class="btn-label">Save Configuration</span> to apply. The session timeout (5 minutes to 24 hours), the failed sign-ins (1 to 50) and the lockout time (1 minute to 24 hours) are enforced as saved.</p><p>An account locked by failed sign-ins shows until when it is locked under <span class="menu-label">Users</span>. Click <span class="btn-label">Unlock</span> to open it at once; setting a new password also ends the lock. Only a super administrator can unlock an administrator's account.</p><p>Under <span class="menu-label">Lockdown</span>, scanner blocking, rate limiting and trusted addresses are separate settings, and the page shows what the live firewall rules enforce. Email templates can be saved with the firewall on.</p><p>Under <span class="menu-label">Scheduler</span>, the job <strong>Certificate Expiry Reminders</strong> is off until you switch it on. Below the job list you choose who gets the email: every active Cyber TPRM user, a list of email addresses, or both.</p><p>The Scheduler job <strong>Public Registries</strong> is off until you switch it on. It downloads the public FedRAMP Marketplace list once a day; no vendor data is sent. The vendor's <span class="menu-label">Documents</span> tab then suggests matching entries. Only Cyber TPRM and administrators confirm or reject one. A listing changes no score and is no certificate on file.</p>
</div>

<div class="doc-section" id="admin-branding">
    <h2>Branding &amp; Theme</h2>
    <p>Customize the platform appearance: upload the header and footer logos and the favicon, and set the colors of the header, the footer, the buttons and the navigation, and its width. Scroll down to the branding part of <span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span>. Each user can still choose light or dark for themselves, see <a href="#dashboard-modules">Your Profile</a>.</p>
</div>

<div class="doc-section" id="admin-super-admin">
    <h2>Super-Admin Account Tier</h2>
    <p>FairTPRM has two tiers of administrator accounts: <strong>Super Administrators</strong> and <strong>Administrators</strong>.</p>
    <table class="doc-table">
        <tr><th>Tier</th><th>How to recognize it</th></tr>
        <tr><td><strong>Super Administrator</strong></td><td>The account has the <span class="field-label">Super Admin</span> flag, shown in <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span></td></tr>
        <tr><td><strong>Administrator</strong></td><td>The account is an administrator or is in the built-in Administrator group, without the Super Admin flag</td></tr>
    </table>
    <h3>What only a super administrator can do</h3>
    <ul>
        <li>Create, edit, deactivate or remove administrator accounts, and add people to the Administrator group</li>
        <li>Create and change ACL groups</li>
        <li>Open <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Database Backup</span> and <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML SSO</span></li>
        <li>Take exceptional access to a restricted contract, or delete a contract alone</li>
    </ul>
    <p>This keeps an ordinary administrator from creating more administrators or raising their own rights.</p>
    <div class="callout callout-warning">
        <strong>Recovery:</strong> the first account created during installation is a super administrator. Keep at least two such accounts. If single sign-on fails, the <a href="#admin-saml">break-glass local login</a> gets you back in.
    </div>
</div>

<div class="doc-section" id="admin-users">
    <h2>User Management</h2>
    <p>Manage user accounts and group assignments. Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span>.</p>

    <h3>Assigning Users to ACL Groups</h3>
    <ol class="steps">
        <li>Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span>.</li>
        <li>Find the user in the list.</li>
        <li>Click the <span class="btn-label">Groups</span> button next to the user's name.</li>
        <li>A modal will appear showing all available groups with checkboxes. Check the groups you want to assign (e.g., <strong>Cyber GRC</strong>, <strong>Administrator</strong>).</li>
        <li>Click <span class="btn-label">Save Assignments</span>.</li>
    </ol>
    <p>Beyond assigning the shipped groups, super administrators can build their own groups with a custom permission set, see <a href="#admin-acl-groups">ACL Groups &amp; Custom Access Control</a>.</p>

    <h3>When someone leaves: Departed users</h3>
    <p>Deactivating an account only stops the person from signing in. Removing it (here, or from your identity provider through SCIM) ends all access for good, but the name stays on everything they did. What they were responsible for, such as vendors, tasks and controls, becomes unassigned:</p>
    <ol class="steps">
        <li>Go to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Departed users</span> and click <span class="btn-label">Open</span> next to the person.</li>
        <li>Select some or all of the records, choose a person who may hold them, and click <span class="btn-label">Reassign selected</span>. Records nobody needs can be closed with a note.</li>
        <li>Contract duties go to Legal instead, see <a href="#legal-clm-account-changes">Contract Duties When an Account Changes</a>.</li>
    </ol>
</div>

<div class="doc-section" id="admin-acl-groups">
    <h2>ACL Groups &amp; Custom Access Control</h2>
    <p>The platform ships with built-in groups: Administrator, Cyber TPRM, Procurement, Stakeholder, Auditor, Cyber GRC, GRC Contributors, Legal, Posture Management (used with Grip) and Authorized Signers (used with CLM). <strong>Super administrators</strong> can also create their own groups and tune exactly what each one can do. Open <span class="menu-label">Admin</span> &rarr; <span class="menu-label">ACL Groups</span>. Any administrator can view this page; only super administrators see the create, edit, and permission controls.</p>

    <h3>The shipped groups are protected</h3>
    <p>The built-in groups are marked <strong>System</strong>. They cannot be deleted or renamed, and their permissions are read-only: you can open <span class="btn-label">View Permissions</span> to see exactly what they grant, but not change them. This keeps the defaults everyone relies on stable.</p>

    <h3>Creating a custom group</h3>
    <ol class="steps">
        <li>Click <span class="btn-label">+ Create Group</span>.</li>
        <li>Enter a <span class="field-label">Group Name (machine)</span> (lowercase letters, numbers, underscores &mdash; this is fixed once created), a friendly <span class="field-label">Display Name</span>, and a <span class="field-label">Description</span>.</li>
        <li>Optionally use <span class="field-label">Copy permissions from</span> to <strong>clone</strong> an existing group (including a System group) as your starting point, then refine it. Leave it on <em>Start with no permissions</em> to build up from nothing.</li>
        <li>Click <span class="btn-label">Create Group</span>.</li>
    </ol>

    <h3>Tuning the permission matrix</h3>
    <p>Open a custom group's <span class="btn-label">Permissions</span>. Permissions are grouped by module (Vendor Onboarding, FAIR Analysis, Assessments, Security Rating (SRS), Annual Reviews, GRC, Posture Management (Grip), and Api). Each permission is tagged as either <strong>Read</strong> or <strong>Read/Write</strong>, and each module has three one-click presets:</p>
    <ul>
        <li><span class="btn-label">Read</span> &mdash; grants only the view/list/export permissions for that module.</li>
        <li><span class="btn-label">Read &amp; Write</span> &mdash; grants everything (view <em>and</em> change).</li>
        <li><span class="btn-label">None</span> &mdash; clears the module.</li>
    </ul>
    <p>Click <span class="btn-label">Save Permissions</span> when done. Granting <strong>Read</strong> never implies write access &mdash; the ability to change something is always a separate, explicit grant. All group changes are audit-logged.</p>
</div>

<div class="doc-section" id="admin-templates">
    <h2>Assessment Template Builder</h2>
    <p>The <strong>Template Builder</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Template Builder</span>) is where administrators and Cyber TPRM users design assessment and onboarding questionnaires. Use <span class="btn-label">+ Add Section</span> and <span class="btn-label">+ Add Question</span> to build a template.</p>

    <h3>Who can send a template, and gap rules</h3>
    <p><span class="field-label">Who can send this assessment</span> limits a template to chosen groups; administrators and Cyber TPRM can always send it. The CCPA questionnaire uses this to let Legal send it to any vendor. A question can also carry a gap rule: when the answer is not the compliant one, reviewers see it as a gap with a severity and guidance. Respondents never see gap rules.</p>

    <h3>Question types and field mapping</h3>
    <p>A question's <span class="field-label">Question Type</span> now includes <strong>Phone</strong>, <strong>VAT Number</strong>, <strong>Checkboxes</strong>, and <strong>Button Group (Multi)</strong> in addition to the familiar text, dropdown, and radio types (see <a href="#custom-onboarding">Custom Onboarding Fields</a> for what each captures). A question's <span class="field-label">Field Name</span> maps its answer onto a vendor field; pick a built-in field or a custom one you registered under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span>.</p>

    <h3>Certificate Upload Instructions</h3>
    <p>On a template you can fill in <span class="field-label">Certificate Upload Instructions</span> &mdash; the text shown to a vendor in the <em>&ldquo;Do you have a Certificate?&rdquo;</em> prompt. This lets a template invite any certificate (SOC 2 Type 2, ISO 27001, and so on), not just ISO 27001. If you leave it blank, a generic message is shown.</p>

    <h3>Role-based visibility on onboarding templates</h3>
    <p>For <strong>onboarding</strong> templates, custom sections and questions carry <span class="field-label">Visible to Roles</span> and <span class="field-label">Visible and Editable Roles</span> controls, so you decide who can see and edit each custom field. See <a href="#custom-onboarding">Custom Onboarding Fields &amp; the Custom Data Tab</a>.</p>

    <h3>Deactivated templates are hidden by default</h3>
    <p>The template list shows only <strong>active</strong> templates. If any have been deactivated, a <span class="btn-label">Show Deactivated (N)</span> button reveals them (and toggles back to <span class="btn-label">Hide Deactivated (N)</span>), keeping a long-lived tenant's list focused on the templates actually in use without losing access to retired ones.</p>
</div>

<div class="doc-section" id="admin-risk-scoring">
    <h2>Risk Scoring &amp; Maturity Configuration</h2>
    <p>Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Risk scoring</span> to customize how risks are displayed and scored across the Risk Register, its heatmap, and all risk forms. Changes take effect immediately; no restart is required.</p>

    <h3>Risk bands</h3>
    <p>The platform uses four risk bands: <strong>Critical</strong>, <strong>High</strong>, <strong>Medium</strong>, and <strong>Low</strong>. For each band you can change three things:</p>
    <ul>
        <li><strong>Display label</strong> -- The name shown on badges, reports, and the risk register (e.g., change "Critical" to "Very High" to match your ISMS).</li>
        <li><strong>Score threshold</strong> -- The minimum score (1&ndash;25) a risk must reach to fall into this band. The thresholds must stay in order: Critical &gt; High &gt; Medium. The platform enforces this automatically.</li>
        <li><strong>Color</strong> -- Use the color picker or type a hex code directly. A live preview badge updates as you type so you can see the result before saving.</li>
    </ul>
    <p>Click <span class="btn-label">Save Settings</span> to apply. Click <span class="btn-label">Reset to Defaults</span> to restore all original values.</p>

    <div class="callout callout-info">
        <strong>Default thresholds:</strong> Critical &ge;20, High &ge;12, Medium &ge;6, Low &lt;6. The underlying score formula (Likelihood &times; Impact, 1&ndash;25) does not change.
    </div>

    <h3>Likelihood and consequence level names</h3>
    <p>The risk register uses a 5&times;5 matrix. You can rename all five likelihood levels (default: Rare / Unlikely / Possible / Likely / Almost Certain) and all five consequence levels (default: Insignificant / Minor / Moderate / Major / Catastrophic) to match your organization's approved terminology. These are display labels only -- the underlying numeric values and scoring formula are unchanged.</p>

    <h3>Risk category names</h3>
    <p>The seven risk category labels (Strategic, Operational, Financial, Compliance, Reputational, Technology, Third Party) can also be renamed to match your internal language.</p>

    <h3>Configurable maturity models (SSE-CMM / CMMI)</h3>
    <p>Scroll down on the Risk scoring page to reach the <strong>Maturity Model</strong> section. By default the platform uses a built-in 4-level maturity scale (Initial / Developing / Defined / Managed). This feature lets you switch to a 5-level scale or rename the levels to match CMMI or SSE-CMM, without changing anything else.</p>

    <h4>Enabling the custom model</h4>
    <ol class="steps">
        <li>Tick <span class="field-label">Enable custom maturity model</span>. The configuration fields appear below the toggle.</li>
        <li>Under <span class="field-label">Number of Maturity Levels</span>, choose <strong>4 levels</strong> (default) or <strong>5 levels</strong> (CMMI / SSE-CMM).</li>
        <li>Type your own label into each level field. You can also click one of the preset buttons:
            <ul>
                <li><span class="btn-label">Apply SSE-CMM (5 levels)</span> -- fills in Performed Informally / Planned and Tracked / Well Defined / Quantitatively Controlled / Continuously Improving.</li>
                <li><span class="btn-label">Reset to Default (4 levels)</span> -- fills in the original Initial / Developing / Defined / Managed labels.</li>
            </ul>
        </li>
        <li>Click <span class="btn-label">Save Maturity Settings</span>.</li>
    </ol>

    <h4>Where the configured scale appears</h4>
    <p>Once saved, the configured scale is reflected everywhere maturity is shown:</p>
    <ul>
        <li><strong>Assessment Questionnaire</strong> -- the maturity picker shows your label names on the buttons and in the tooltips.</li>
        <li><strong>CSF Maturity Score dashboard</strong> -- the overall score and domain scores are reported out of your configured maximum (4.0 or 5.0).</li>
        <li><strong>Frameworks page</strong> -- the per-framework average maturity shows "X.XX / 4.00" or "X.XX / 5.00".</li>
        <li><strong>Assessment PDF report</strong> -- the tier boxes, tier labels, and bar widths all use your configured levels and labels.</li>
    </ul>

    <div class="callout callout-warning">
        <strong>Turning the feature off</strong> restores the default 4-level behavior everywhere. Historical assessment data already stored (maturity ratings 1&ndash;4) is not changed -- existing answers simply map to the default labels again.
    </div>
</div>

<div class="doc-section" id="workflow-rules">
    <h2>Workflow Rules</h2>
    <p>Workflow rules create follow-up assessments for you. Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Workflow Rules</span>. Administrators and Cyber TPRM users can manage them.</p>

    <h3>How rules work</h3>
    <p>Each rule has three parts:</p>
    <ul>
        <li><strong>Trigger:</strong> a vendor's onboarding is approved, or a chosen assessment template is completed.</li>
        <li><strong>Condition:</strong> always, or only when a question equals a value. For example: the vendor answered that its product uses AI.</li>
        <li><strong>Action:</strong> one or more assessments are created and emailed to the <span class="field-label">Vendor Contact</span>, the <span class="field-label">Stakeholder</span> or the <span class="field-label">Assessment Creator</span>.</li>
    </ul>

    <h3>Chains</h3>
    <p>When an assessment created by a rule is completed, the rules for that template run in turn, so you can build a chain. A loop guard stops rules that would trigger each other forever.</p>

    <h3>Creating a rule</h3>
    <ol class="steps">
        <li>Click <span class="btn-label">+ Create Rule</span> and enter a <span class="field-label">Rule Name</span>.</li>
        <li>Choose the trigger.</li>
        <li>Choose the condition: always, or a question and the value it must equal.</li>
        <li>Tick the assessments to create, and choose who receives them.</li>
        <li>Click <span class="btn-label">Create Rule</span>. You can disable, edit or delete a rule later.</li>
    </ol>

    <div class="callout callout-info">
        <strong>Every approval counts.</strong> Rules run whether a vendor is approved on its own page or in bulk on the vendor list.
    </div>
</div>

<div class="doc-section" id="admin-ai-costs">
    <h2>AI Usage &amp; Cost Limits</h2>
    <p>Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">AI Integration</span> to manage AI platform settings and monitor spending.</p>
    <h3>Usage and rates</h3>
    <p>The <strong>AI Usage, Cost and Monthly Limit</strong> card shows this month's AI usage by feature and what it cost, with a projection to the end of the month. For each platform you can enter your provider's rates: US dollars per <strong>1 million</strong> input and output tokens, and per 1,000 web searches. The <span class="field-label">Cost estimator</span> prices this month's usage on every platform, so you can compare before you switch.</p>
    <h3>Monthly limit</h3>
    <p>Set the <span class="field-label">Monthly AI limit</span> in US dollars or in tokens, or leave it at no limit. When usage reaches it, every AI feature stops until the first day of the next month. <span class="field-label">Warn at (% of limit)</span> shows a warning earlier, and you can pause background jobs, such as the vendor privacy review, at that point to keep the rest for people. Click <span class="btn-label">Save rates and limit</span>.</p>
    <div class="callout callout-info">
        <strong>Privacy note:</strong> assessment answers, vendor data and, when AI review of contracts is on, contract text are sent to the AI platform you configure. Check your agreement with that provider.
    </div>
</div>

<div class="doc-section" id="admin-email">
    <h2>Email Configuration</h2>
    <p>Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>. Email is sent through <strong>Microsoft 365 (Graph API)</strong> or an <strong>SMTP</strong> server (host, port, user name, password, encryption and sender address). Click <span class="btn-label">Save Email Settings</span>, then send a test email. The other tabs hold the wording of the emails and the settings for procurement updates, breach alerts and Shadow SaaS.</p>
</div>

<div class="doc-section" id="admin-saml">
    <h2>SAML / SSO</h2>
    <p><strong>Only a super administrator can open this page.</strong></p>
    <p>Configure Single Sign-On using SAML 2.0. Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML SSO</span>. This allows users to log in using your organization's identity provider (Okta, Microsoft Entra ID, etc.).</p>
    <ol class="steps">
        <li>Tick <span class="field-label">Enable SAML 2.0</span>.</li>
        <li>Fill in every required Identity Provider field (<span class="field-label">IdP Entity ID</span>, <span class="field-label">IdP Single Sign-On URL</span>, <span class="field-label">IdP X.509 Certificate</span>) and Service Provider field (<span class="field-label">SP Entity ID</span>, <span class="field-label">SP Assertion Consumer Service URL</span>). SSO only activates once <strong>all</strong> of these are filled in; a partially completed form stays disabled.</li>
        <li>Click <span class="btn-label">Save SAML Configuration</span>.</li>
    </ol>

    <h3>Running local login and SSO together</h3>
    <p>By default, enabling SSO does <strong>not</strong> turn off the local username/password form &mdash; the login page shows a <strong>Sign in with SSO</strong> button <em>and</em> a local sign-in option, so both work side by side. The behavior is controlled by a single local-login switch:</p>
    <table>
        <tr><th>Mode</th><th>What users see</th></tr>
        <tr><td><strong>Local login enabled</strong> (default)</td><td>SSO button <em>and</em> the username/password form. Use this to run both at once.</td></tr>
        <tr><td><strong>Local login disabled</strong> (SSO-only)</td><td>SSO is the only path for normal users. The designated <strong>break-glass admin</strong> account can still sign in locally, so a broken identity provider can never lock everyone out.</td></tr>
    </table>
    <p>If SAML is not actually configured, the switch is ignored and local login always stays available (anti-lockout safety net).</p>

    <h3>Break-glass: allow SAML and local login together (config file)</h3>
    <p>The local-login switch can be set two ways. The config-file setting, when present, <strong>takes precedence over the database value</strong> &mdash; a break-glass control that needs no database access, so you can always restore local login even if SSO is misbehaving.</p>
    <table>
        <tr><th>Where</th><th>How</th></tr>
        <tr><td>Admin &rarr; SAML SSO page</td><td>In the <strong>Connection Settings</strong> card, tick or untick <span class="field-label">Allow local username/password login (in addition to SSO)</span> and click <span class="btn-label">Save SAML Configuration</span>. This writes the <code>local_login_enabled</code> setting (enabled by default); no SQL is needed.</td></tr>
        <tr><td>Config file (wins if set)</td><td>In <code>config/config.php</code>, under the <code>auth</code> block, set <code>'local_login_enabled' =&gt; true</code> to keep local login always available (both local + SSO), or <code>false</code> for SSO-only. This <strong>overrides</strong> the toggle above; while it is set, the checkbox on the SAML page is shown read-only. Remove the line to manage it from the UI again. Restart the container after editing <code>config.php</code>.</td></tr>
    </table>
    <p>To run <strong>both SAML and local login</strong> with no database changes, configure SAML as above and add this to the <code>auth</code> block of <code>config/config.php</code>, then restart the container:</p>
    <pre><code>'auth' =&gt; [
    // ...
    // Break-glass: true = local login always available alongside SSO;
    // false = SSO-only (break-glass admin can still log in locally).
    'local_login_enabled' =&gt; true,
],</code></pre>
</div>

<div class="doc-section" id="admin-ai">
    <h2>AI Integration</h2>
    <p>Enable AI-powered features including assessment note refinement, control suggestions, vendor commentary, plain-word explanations of FAIR results (the AI never sets or changes a figure), contract review, vendor privacy review, and report language assistance. Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">AI Integration</span> to choose a provider and enter its API key. Only one platform is active at a time. The FAIR / Structured Output Model applies to OpenWebUI only.</p>
    <p>Supported AI platforms:</p>
    <ul>
        <li><strong>Anthropic (Claude)</strong> &mdash; connects directly to Claude's native API (e.g. <code>claude-opus-4-8</code>). Paste your Anthropic API key; the endpoint defaults to the standard Messages URL. Supports live <strong>web search</strong>, so Breach Alerts and OSINT scans are grounded on current, cited sources.</li>
        <li><strong>OpenAI (ChatGPT)</strong> &mdash; connects directly to OpenAI (e.g. <code>gpt-4o</code>). Paste your OpenAI API key. For Breach &amp; OSINT scans it uses a web-search-capable model (default <code>gpt-4o-search-preview</code>) so those scans are grounded on live sources.</li>
        <li><strong>OpenWebUI</strong> &mdash; JWT bearer token against an OpenAI-compatible endpoint.</li>
        <li><strong>LibreChat</strong> &mdash; API-key auth, agent-based; the agent manages its own model and sampling.</li>
        <li><strong>Custom</strong> &mdash; paste a curl-style headers + body template for any other OpenAI-compatible (or orchestrator) endpoint.</li>
    </ul>
    <p><strong>Choosing &amp; loading a model:</strong> after entering and <strong>saving</strong> a key, click <span class="btn-label">Load models</span> to fetch the model list. The button is on the OpenWebUI and OpenAI cards and next to the shared FAIR model field, which applies to OpenWebUI only. For Anthropic, type the model name directly (e.g. <code>claude-opus-4-8</code>).</p>
    <p><strong>Breach Alerts grounding:</strong> the Breach &amp; OSINT scanners need a provider that can search the web. <strong>Anthropic (Claude)</strong> and <strong>OpenAI (ChatGPT)</strong> both ground natively; OpenWebUI / LibreChat ground only if the underlying agent has browsing; the Custom platform grounds only when a Web Search URL is configured.</p>
    <p>The active AI provider also powers <strong>automatic translation of assessment questions</strong> (see <a href="#language">Changing Your Language</a>).</p>
</div>

<!-- ================================================================
     LARGE DATABASE BACKUPS
     ================================================================ -->
<div class="doc-section" id="admin-backup">
    <h2>Large Database Backups &amp; Restores</h2>
    <p><strong>Only a super administrator can open this page.</strong></p>
    <p>Backup and restore (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Database Backup</span>) handle <strong>multi-gigabyte databases</strong> and individual records approaching <strong>1&nbsp;GB</strong>. Create a backup and download it before every upgrade, and keep a copy off the server. Restoring replaces all current data; you type <code>RESTORE</code> to confirm.</p>
    <div class="callout callout-info">
        <strong>For very large databases:</strong> A backup or restore of a multi-gigabyte file can take a while &mdash; leave the page open until it finishes. Extremely large datasets (tens of gigabytes) are best restored from the server command line.
    </div>
</div>

<div class="doc-section" id="admin-updates">
    <h2>Updating the Platform</h2>
    <p>Administrators can check for new versions in the platform. Navigate to <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Version</span>.</p>
    <ol class="steps">
        <li>The <strong>Current Status</strong> card shows your <span class="field-label">Installed Version</span> and whether a newer one is available.</li>
        <li>The page checks the registry each time you open it. If your registry needs a sign-in, open <strong>Registry credentials</strong> in the <span class="field-label">Update Server</span> card. The registry address itself is fixed.</li>
        <li>Open the recommended upgrade steps on the page and follow them on the host: back up, download the new image, and replace the container.</li>
    </ol>
    <p><strong>Host upgrade or Upgrade button?</strong> The host upgrade replaces the whole container, including the operating system and its security fixes. The Upgrade button replaces the application files only.</p>
    <div class="callout callout-danger">
        <strong>Moving to 3.1.0 from 3.0.1 or older:</strong> use the host upgrade. The first start upgrades the database folder to MariaDB 11.8. This cannot be reversed, and an older image can no longer open that folder. Create a backup under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Database Backup</span> and download it first. Never run <code>docker compose down -v</code>: it deletes your database.
    </div>
</div>


<!-- ================================================================
     FAQ (SEARCHABLE)
     ================================================================ -->
<div class="doc-section" id="faq">
    <h2>Frequently Asked Questions</h2>
    <p>Type a keyword below to instantly filter the questions &mdash; for example <em>contract</em>, <em>CCPA</em>, <em>VID</em>, <em>Grip</em>, or <em>password</em>.</p>
    <div class="faq-search-wrap">
        <input type="text" id="faqSearch" class="faq-search" placeholder="Search the FAQ&hellip;" aria-label="Search frequently asked questions" autocomplete="off">
    </div>
    <p class="faq-count" id="faqCount"></p>
    <div id="faqList">

        <details class="faq-item"><summary>Can users sign in with both SSO and a local password at the same time?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Yes. Enabling SAML/SSO does <strong>not</strong> turn off local login by default: the login page shows a <strong>Sign in with SSO</strong> button and a local username/password option together. You control this with the <strong>Allow local username/password login</strong> checkbox on the <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML SSO</span> page (leave it ticked to run both; untick it for SSO-only, where the break-glass admin can still log in locally). For a no-database break-glass control, the same setting can be forced in <code>config/config.php</code> via <code>'local_login_enabled' =&gt; true</code>, which overrides the checkbox. See <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>SSO is misconfigured and no one can log in. How do I get back in?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>Use the break-glass control: in <code>config/config.php</code>, under the <code>auth</code> block, set <code>'local_login_enabled' =&gt; true</code> and restart the container. This re-enables the local username/password form regardless of the database setting, so you can sign in and fix the SAML configuration. See <a href="#admin-saml">SAML / SSO</a>.</p></div></details>

        <details class="faq-item"><summary>How do I change the language of the platform?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>Click <strong>Profile</strong> (top-right), open the <strong>Language Preference</strong> card, choose your language, and click <strong>Update Language</strong>. This only changes your own screen. See <a href="#language">Changing Your Language</a>.</p></div></details>

        <details class="faq-item"><summary>Which languages are supported?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>English, Spanish, Italian, Ukrainian, Chinese (Simplified), Hindi, French, and Portuguese. Your administrator decides which of these appear in your list; English is always available.</p></div></details>

        <details class="faq-item"><summary>I changed my language but some text is still in English. Why?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>A few different things can stay in English even after you switch language:</p>
            <ul>
                <li><strong>Interface text that has not been translated yet.</strong> Menus, buttons, and labels are translated wherever a translation exists for your language. If a particular string has not been translated into your language yet, it falls back to English rather than showing a blank &mdash; so you may see the occasional English label.</li>
                <li><strong>Anything that was typed in.</strong> Content you or your vendors enter &mdash; vendor names, notes, uploaded document names, free-text answers &mdash; is shown exactly as it was written, in whatever language that was.</li>
                <li><strong>Assessment questions without an AI provider.</strong> Vendor assessment <em>question</em> text is translated automatically only when your administrator has configured an AI provider; without one, questions stay in the language they were authored in. Stored answer values always remain in English so scoring stays consistent.</li>
                <li><strong>Emails and some third-party components</strong> are not controlled by your language setting.</li>
            </ul>
            <p>If you see an interface label that should be translated but is not, let your administrator know so the missing text can be added.</p></div></details>

        <details class="faq-item"><summary>Why can't I submit my vendor for review?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>A vendor can only be submitted once it has completed <strong>Procurement Onboarding</strong> (set to <strong>Yes</strong>) and has a valid <strong>Vendor ID (VID)</strong> of 4&ndash;8 digits. Open the vendor, fill in both on the <strong>Vendor Information</strong> card, save, then click <strong>Submit for Review</strong>. See <a href="#onboarding-workflow">Vendor Onboarding</a> and <a href="#troubleshooting">Troubleshooting</a>.</p></div></details>

        <details class="faq-item"><summary>What is a Vendor ID (VID) and where do I get it?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>The VID is a 4&ndash;8 digit number assigned to the vendor by your procurement system when the vendor is onboarded. It links the vendor here to your procurement and finance records. If you don't have one, the vendor has not finished procurement onboarding yet.</p></div></details>

        <details class="faq-item"><summary>The field on my vendor says "VSU Onboarded", but the guide says "Procurement Onboarding". Which is it?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>They are the same field. It was renamed to the clearer <strong>"Procurement Onboarding"</strong>. A template made in an earlier release can still show the old name; an administrator can change the question text in the Template Builder.</p></div></details>

        <details class="faq-item"><summary>I don't see the Legal section in the sidebar. Why?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>It appears only when an administrator has switched on the CCPA or CLM module under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span>, and only for people whose group may use it. See <a href="#legal-overview">The Legal Section</a>.</p></div></details>

        <details class="faq-item"><summary>Who can see and edit contracts?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>By default Legal and administrators manage contracts, Cyber TPRM reads and comments, and Procurement works on intake and drafting and reads the rest. Legal can choose a stricter policy or restrict a single contract. See <a href="#legal-clm-access">Contract Access Policy</a>.</p></div></details>

        <details class="faq-item"><summary>What is the difference between Procurement Contracts and Legal Contracts (CLM)?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p><span class="menu-label">Legal</span> &rarr; <span class="menu-label">Contracts (CLM)</span> is where a contract is drafted, negotiated, signed and renewed. <span class="menu-label">Procurement</span> &rarr; <span class="menu-label">Contracts</span> lists the contract documents filed with vendors. A contract executed in CLM is filed there automatically, with the same expiration date.</p></div></details>

        <details class="faq-item"><summary>How do I know whether a vendor falls under the CCPA?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>Look at the <strong>California Privacy (CCPA)</strong> card on the vendor's page, or open <span class="menu-label">Legal</span> &rarr; <span class="menu-label">CCPA Vendors</span>. The status comes from the onboarding answers or was set by hand. See <a href="#legal-ccpa">CCPA Vendors</a>.</p></div></details>

        <details class="faq-item"><summary>Where do I sign a contract?<span class="faq-tag">Legal</span></summary>
            <div class="faq-body"><p>If you are an authorized signer, open <span class="menu-label">Pending Signatures</span> at the top of the sidebar. Everyone else signs through the link in their email. See <a href="#legal-clm-signing-authorities">Authorized Signers</a> and <a href="#legal-contract-signature">Electronic Signature</a>.</p></div></details>

        <details class="faq-item"><summary>What does "AI Review" mean for a vendor?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>It is a separate review status for vendors whose services use AI, so they can be tracked apart from ordinary reviews. A Cyber TPRM user or admin moves a vendor into it with the <strong>Force AI Review</strong> link. See <a href="#ai-review">AI Review for Vendors</a>.</p></div></details>

        <details class="faq-item"><summary>I don't see the "Force AI Review" link. Why?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>It only appears when you have approval permission, the vendor's <strong>Services Use AI</strong> field is <strong>Yes</strong>, and the vendor is not already in AI Review.</p></div></details>

        <details class="faq-item"><summary>What is the Procurement Cyber Status page?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>A plain-language page (<strong>TPRM &rarr; Procurement &rarr; Cyber Status</strong>) where procurement can see which vendors the cyber team is reviewing and read dated updates the cyber team posts. See <a href="#procurement-cyber-status">Procurement Cyber Status</a>.</p></div></details>

        <details class="faq-item"><summary>How does procurement get update emails?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>An administrator turns on the <strong>Procurement Update Digest</strong> under <strong>Admin &rarr; Email Settings</strong> and adds recipient addresses. It is emailed weekly (by default Mondays at 7:00 AM) and can also be sent on demand.</p></div></details>

        <details class="faq-item"><summary>What is Grip and what does it do here?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Grip Security discovers SaaS apps used across your organization. When connected (<strong>Admin &rarr; Shadow SaaS</strong>), the platform automatically pulls those apps, their user counts, risk scores, and alerts into your Shadow SaaS list. See <a href="#shadow-saas-grip">Grip Shadow SaaS Integration</a>.</p></div></details>

        <details class="faq-item"><summary>What's the difference between the Grip and Hero integrations?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Both feed the same Shadow SaaS list from a third-party discovery service &mdash; Grip Security or HERO Security &mdash; and both share the Zscaler blocking and the Scheduled Rehydration job. They are <strong>mutually exclusive</strong>: enabling one disables the other, so you run whichever provider your organization uses. See <a href="#shadow-saas-hero">Hero Shadow SaaS Integration</a>.</p></div></details>

        <details class="faq-item"><summary>My Grip "Test Connection" failed. What should I check?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Confirm the <strong>Server (Tenant Base URL)</strong> ends in <code>/public/saas</code>, that the <strong>API Token</strong> is current, and that your server can reach the Grip endpoint. A token error reports <em>"Unauthorized — token rejected"</em>; a URL error reports <em>"Endpoint not found — check base URL"</em>.</p></div></details>

        <details class="faq-item"><summary>What does the Zscaler integration do?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>When you <strong>Deny</strong> an unsanctioned app, the platform can add its web domain to a blocking URL Category in your Zscaler account so people can't reach it. Clicking <strong>Allow</strong> on a denied app later onboards it as a vendor and removes the block. See <a href="#zscaler">Zscaler Blocking Integration</a>.</p></div></details>

        <details class="faq-item"><summary>What's the difference between Allow, Deny, and Dismiss on a Shadow SaaS app?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p><strong>Allow</strong> begins onboarding the app as a vendor; <strong>Deny</strong> marks it unsanctioned (and can block it in Zscaler); <strong>Dismiss</strong> hides it from the list. Dismissed apps stay dismissed even after future syncs.</p></div></details>

        <details class="faq-item"><summary>How do I find a page or setting quickly?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Press <code>/</code> or <code>Ctrl+K</code>, or click <span class="btn-label">Search</span> at the top of the sidebar, and type a part of its name.</p></div></details>

        <details class="faq-item"><summary>Who can see the GRC module?<span class="faq-tag">Access</span></summary>
            <div class="faq-body"><p>Users in the <strong>Administrator</strong>, <strong>Cyber GRC</strong>, or <strong>Auditor</strong> groups see the full module. GRC Contributors see a shorter GRC menu with Task Inbox, Assessment Questionnaire and Risk Register. If you don't see the module, ask your administrator to add you to the right group. See <a href="#roles">User Roles &amp; Permissions</a>.</p></div></details>

        <details class="faq-item"><summary>How do I turn on two-factor authentication (2FA)?<span class="faq-tag">Account</span></summary>
            <div class="faq-body"><p>Open <strong>Profile</strong> and use the <strong>Two-Factor Authentication (TOTP)</strong> card to enable it with an authenticator app such as Google Authenticator or Microsoft Authenticator.</p></div></details>

        <details class="faq-item"><summary>Can I save or print this documentation?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Yes. An administrator can. In the product, they open <strong>Documentation</strong> in the left sidebar (only administrators have this link) and click <strong>Download PDF</strong> at the top of that page. It produces a formatted document with a cover page, table of contents, and page numbers.</p></div></details>

        <details class="faq-item"><summary>How do I know which version I'm running?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>Administrators can check <strong>Admin &rarr; Version</strong>. This guide describes <strong>v3.1.0</strong>. See <a href="#admin-updates">Updating the Platform</a>.</p></div></details>

    </div>
    <p class="faq-no-results" id="faqNoResults">No questions match your search. Try a different keyword.</p>
</div>


<!-- ================================================================
     TROUBLESHOOTING
     ================================================================ -->
<div class="doc-section" id="troubleshooting">
    <h2>Troubleshooting</h2>

    <h3>Why onboarding through procurement matters (the VID &amp; Procurement Onboarding rule)</h3>
    <p>This is the single most common thing that stops a vendor from moving forward, so it is worth understanding. The <strong>Submit for Review</strong> button on a draft vendor <strong>will not work</strong> until two procurement facts are recorded on the vendor:</p>
    <ul>
        <li><strong>Procurement Onboarding = Yes</strong> &mdash; confirmation that the vendor has been set up and vetted through your organization's procurement process.</li>
        <li>A valid <strong>Vendor ID (VID)</strong> &mdash; the 4&ndash;8 digit number procurement assigns to the vendor.</li>
    </ul>
    <p>Why enforce this? Because the VID is the shared key that links this vendor to procurement, finance, and contract records. If the cyber team reviewed and approved a vendor that procurement had never onboarded, you would end up with duplicate or "ghost" vendors, security work that can't be tied back to a real purchase order, and reports that don't reconcile. Requiring procurement onboarding <em>first</em> keeps the security review and the procurement record pointing at the same, real vendor.</p>
    <div class="callout callout-warning">
        <strong>Fix it:</strong> Open the vendor, and on the <strong>Vendor Information</strong> card set <strong>Procurement Onboarding</strong> to <strong>Yes</strong> and enter the 4&ndash;8 digit <strong>Vendor ID (VID)</strong> from your procurement system. Save, then click <strong>Submit for Review</strong> again. If you don't have a VID yet, the vendor hasn't completed procurement onboarding &mdash; start there.
    </div>

    <h3>Common issues and how to resolve them</h3>
    <table class="doc-table">
        <tr><th>Symptom</th><th>Likely cause &amp; fix</th></tr>
        <tr><td>"Cannot submit: Vendor must be onboarded at VSU before submission&hellip;"</td><td>The <strong>Procurement Onboarding</strong> field isn't set to <strong>Yes</strong>. Set it to Yes on the Vendor Information card and save.</td></tr>
        <tr><td>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits)&hellip;"</td><td>The <strong>Vendor ID</strong> is missing or not 4&ndash;8 digits. Enter a valid VID from procurement.</td></tr>
        <tr><td>"Only draft requests can be submitted for review."</td><td>The vendor is already past Draft. You can only submit a request that is still in <strong>Draft</strong> status.</td></tr>
        <tr><td>The <strong>Submit for Review</strong> button isn't visible</td><td>It only appears for vendors in <strong>Draft</strong> when you have edit permission.</td></tr>
        <tr><td>The <strong>Force AI Review</strong> link is not there</td><td>Set <strong>Services Use AI</strong> to <strong>Yes</strong> on the vendor before forcing AI Review.</td></tr>
        <tr><td>"Too many sign-in attempts. Please wait a few minutes and try again."</td><td>Too many wrong passwords for this user name came from your network address. Wait, up to the lockout time (30 minutes by default), then try again with the right password.</td></tr><tr><td>"Account is locked. Please try again in ... minute(s)."</td><td>The wrong tries reached the limit set in <strong>Admin &rarr; General</strong>. Wait for the time shown, or ask an administrator to click <span class="btn-label">Unlock</span> next to your name under <strong>Admin &rarr; Users</strong>. Setting a new password also ends the lock. Only a super administrator can unlock an administrator account.</td></tr><tr><td>I can't see the GRC module in the sidebar</td><td>You need to be in the <strong>Administrator</strong>, <strong>Cyber GRC</strong>, or <strong>Auditor</strong> group. Ask an administrator. GRC Contributors see a shorter GRC menu: Task Inbox, Assessment Questionnaire and Risk Register.</td></tr>
        <tr><td>My language change didn't stick</td><td>Make sure you clicked <strong>Update Language</strong> (not just changed the drop-down), and that the language is enabled by your administrator.</td></tr>
        <tr><td>Grip "Test Connection" fails</td><td>Check the base URL ends in <code>/public/saas</code> and the API token is valid and current.</td></tr>
        <tr><td>Denying a Shadow SaaS app didn't block it in Zscaler</td><td>Zscaler blocking must be enabled and configured, and the named <strong>URL Category</strong> must already exist in Zscaler.</td></tr>
        <tr><td>Procurement didn't receive the digest email</td><td>Under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>, open the <strong>Procurement</strong> tab and confirm that the digest is enabled with recipients, that the <strong>Procurement Update Digest</strong> job is on under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>, and that a test email arrives.</td></tr>
        <tr><td>The Upgrade button says "Could not fetch manifest"</td><td>A network issue reaching the image registry. Under <strong>Admin &rarr; Version</strong>, the <strong>Update Server</strong> card shows the registry name, which cannot be changed. Check that the server can reach that address and, if the registry needs a sign-in, that the <strong>Registry credentials</strong> on that page are correct.</td></tr>
        <tr><td>The Legal section is missing from the sidebar</td><td>Switch on the CCPA or CLM module under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span> and check that you are in the <strong>Legal</strong> group (or another group that may use it).</td></tr>
        <tr><td>I can't move a contract to Ready for Signature</td><td>The newest version still has tracked changes, comments or hidden text, an approval is missing, or a final review is required. The contract page names the reason.</td></tr>
        <tr><td>I can't edit or upload to a contract</td><td>It is locked for signature, out for signature, or in a status where only Legal edits. Legal can give a Procurement user edit access on the contract. That is not possible once the contract is executed, expired or terminated.</td></tr>
        <tr><td>"Not linked to a vendor" on a contract</td><td>The vendor was typed but not chosen from the list. Edit the contract details, type the name and pick the vendor.</td></tr>
        <tr><td>AI review is not offered on a contract</td><td>Turn on <span class="field-label">AI review of contracts</span> under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Features</span> and set up a platform under <span class="menu-label">Admin</span> &rarr; <span class="menu-label">AI Integration</span>. A reached monthly limit also stops it.</td></tr>
        <tr><td>Acrobat Sign answers "invalid request" when connecting</td><td>Enter your account's own address in <span class="field-label">Account sign-in address (optional)</span>. See <a href="#legal-clm-acrobat-sign">Adobe Acrobat Sign Connector</a>.</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>Still stuck?</strong> Note the exact on-screen message and which page you were on, then contact your platform administrator. Administrators can review <strong>Admin &rarr; Activity Log</strong> for details.
    </div>
</div>


<!-- ================================================================
     GLOSSARY
     ================================================================ -->
<div class="doc-section" id="glossary">
    <h2>Glossary</h2>
    <table class="doc-table">
        <tr><th>Term</th><th>Definition</th></tr>
        <tr><td><strong>ACL</strong></td><td>Access Control List &mdash; defines what actions users in a group can perform</td></tr>
        <tr><td><strong>Action Plan</strong></td><td>A per-vendor tab for scheduling follow-up actions (contact, send assessment, force annual review) with due dates, owners, and status notes; fired daily by the Vendor Remediation Schedule job</td></tr>
        <tr><td><strong>AI Review</strong></td><td>A vendor onboarding status for vendors whose services use AI, tracked separately during review</td></tr>
        <tr><td><strong>Assessment</strong></td><td>A point-in-time compliance evaluation using the unified questionnaire</td></tr>
        <tr><td><strong>CCPA</strong></td><td>California Consumer Privacy Act: a law that gives California residents rights over their personal information and sets terms for contracts with vendors (see <a href="#legal-ccpa">CCPA Vendors</a>)</td></tr>
        <tr><td><strong>Certificate of Completion</strong></td><td>The record of who signed a contract, when and how, added to an executed contract</td></tr>
        <tr><td><strong>CIS Controls</strong></td><td>Center for Internet Security Controls &mdash; a prioritized set of security best practices</td></tr>
        <tr><td><strong>CLM</strong></td><td>Contract Lifecycle Management: the module for drafting, negotiating, signing and renewing contracts (see <a href="#legal-contracts">Contracts (CLM)</a>)</td></tr>
        <tr><td><strong>CMMC</strong></td><td>Cybersecurity Maturity Model Certification &mdash; required for US Department of Defense contractors</td></tr>
        <tr><td><strong>COI</strong></td><td>Certificate of insurance: proof of the cover a vendor carries (see <a href="#legal-clm-insurance">Certificates of Insurance</a>)</td></tr>
        <tr><td><strong>Conformity Status</strong></td><td>Whether a requirement is Conforming, Partial, Non-Conforming, Not Applicable, or Not Assessed</td></tr>
        <tr><td><strong>Control</strong></td><td>A specific security measure implemented to meet compliance requirements</td></tr>
        <tr><td><strong>Crosswalk</strong></td><td>A mapping between two frameworks showing which requirements overlap</td></tr>
        <tr><td><strong>CSF</strong></td><td>NIST Cybersecurity Framework &mdash; a widely-used cybersecurity risk management framework</td></tr>
        <tr><td><strong>Custom Field / Custom Data</strong></td><td>An organization-specific onboarding field with no standard vendor column; captured per vendor and shown on the vendor's Custom Data tab, with per-role visibility (see <a href="#custom-onboarding">Custom Onboarding Fields</a>)</td></tr>
        <tr><td><strong>Domain</strong></td><td>A category of security questions (e.g., Governance, Identity &amp; Access Management)</td></tr>
        <tr><td><strong>Evidence</strong></td><td>Documents, screenshots, or files that prove a compliance claim</td></tr>
        <tr><td><strong>FAIR</strong></td><td>Factor Analysis of Information Risk &mdash; a quantitative risk analysis methodology</td></tr>
        <tr><td><strong>FairScore</strong></td><td>The overall maturity score calculated from assessment responses. On screen it is labeled <strong>CSF Maturity Score</strong></td></tr>
        <tr><td><strong>Finding</strong></td><td>An issue discovered during an audit (nonconformity, observation, opportunity, or strength)</td></tr>
        <tr><td><strong>Framework</strong></td><td>A compliance standard like SOC 2, ISO 27001, PCI DSS, etc.</td></tr>
        <tr><td><strong>Gap (CCPA)</strong></td><td>An answer in a vendor questionnaire that does not meet the requirement, listed with its citation and severity</td></tr>
        <tr><td><strong>GRC</strong></td><td>Governance, Risk, and Compliance</td></tr>
        <tr><td><strong>Grip</strong></td><td>Grip Security &mdash; a service that discovers SaaS apps in use; can feed the Shadow SaaS list (see <a href="#shadow-saas-grip">Grip Shadow SaaS Integration</a>)</td></tr>
        <tr><td><strong>Hero</strong></td><td>HERO Security &mdash; an alternative Shadow SaaS discovery service that can feed the Shadow SaaS list (mutually exclusive with Grip; see <a href="#shadow-saas-hero">Hero Shadow SaaS Integration</a>)</td></tr>
        <tr><td><strong>HIPAA</strong></td><td>Health Insurance Portability and Accountability Act &mdash; US healthcare data protection law</td></tr>
        <tr><td><strong>ISO 27001</strong></td><td>International standard for information security management systems</td></tr>
        <tr><td><strong>Maturity Rating</strong></td><td>A score indicating how mature a security practice is: 1 (Initial) to 4 (Managed) by default, or up to 5 with a custom maturity model</td></tr>
        <tr><td><strong>Notice deadline</strong></td><td>The last day to tell the other party that a contract will not be renewed</td></tr>
        <tr><td><strong>NIST 800-171</strong></td><td>NIST guidelines for protecting Controlled Unclassified Information (CUI)</td></tr>
        <tr><td><strong>PCI DSS</strong></td><td>Payment Card Industry Data Security Standard</td></tr>
        <tr><td><strong>Playbook</strong></td><td>Legal's position on each contract clause: preferred wording, fallback and red line</td></tr>
        <tr><td><strong>PII</strong></td><td>Personally Identifiable Information (names, emails, addresses, etc.)</td></tr>
        <tr><td><strong>Procurement Onboarding</strong></td><td>Confirmation (Yes/No) that a vendor has been set up through your procurement process; required, along with a valid VID, before a vendor can be submitted for review. (Some older templates call it "VSU Onboarded".)</td></tr>
        <tr><td><strong>Redline</strong></td><td>A copy of a contract that shows every change as a tracked change</td></tr>
        <tr><td><strong>Requirement</strong></td><td>A specific clause or control objective within a compliance framework</td></tr>
        <tr><td><strong>Runbook</strong></td><td>A checklist on a contract page for a special topic, such as the CCPA</td></tr>
        <tr><td><strong>SaaS</strong></td><td>Software as a Service &mdash; cloud applications accessed over the web</td></tr>
        <tr><td><strong>Shadow SaaS</strong></td><td>SaaS apps used in the organization that were never formally approved or assessed</td></tr>
        <tr><td><strong>Authorized signer</strong></td><td>A person who signs contracts for the company inside the app</td></tr>
        <tr><td><strong>SOC 2</strong></td><td>Service Organization Control Type 2 &mdash; trust services criteria for service organizations</td></tr>
        <tr><td><strong>SPII</strong></td><td>Sensitive PII (SSNs, financial data, health records)</td></tr>
        <tr><td><strong>SRS</strong></td><td>Security Rating Service &mdash; the platform's external security rating/grade for a vendor</td></tr>
        <tr><td><strong>SSC (SecurityScorecard)</strong></td><td>A third-party security letter-grade (A&ndash;F) shown for Grip-discovered apps and vendors when Grip is connected</td></tr>
        <tr><td><strong>Subprocessor</strong></td><td>A vendor's own downstream vendor; the same subprocessor shared across several of your vendors indicates supply-chain concentration (see <a href="#tprm-fourth-party">4th Party Risk</a>)</td></tr>
        <tr><td><strong>Tier</strong></td><td>How critical a vendor is to you, set during the cyber review: Tier 1 Critical (rescored monthly), Tier 2 Standard (rescored every 90 days), or Tier 3 Low Priority (rescored yearly)</td></tr><tr><td><strong>TPRM</strong></td><td>Third Party Risk Management</td></tr>
        <tr><td><strong>Unified Question</strong></td><td>A single security question that maps to requirements across multiple frameworks</td></tr>
        <tr><td><strong>VID</strong></td><td>Vendor ID &mdash; a 4&ndash;8 digit identifier assigned to a vendor by your procurement system</td></tr>
        <tr><td><strong>VSU</strong></td><td>The procurement/vendor-setup function; "onboarded at VSU" means the vendor has completed Procurement Onboarding</td></tr>
        <tr><td><strong>Zscaler</strong></td><td>A web-security service that can block website domains; integrated so unsanctioned apps can be blocked on Deny (see <a href="#zscaler">Zscaler Blocking</a>)</td></tr>
    </table>
</div>


                </div><!-- /.doc-body -->

                <!-- Sticky right-side TOC (screen only) -->
                <nav class="doc-sidebar-toc" id="sidebarToc">
                    <h4>Getting Started</h4>
                    <a href="#overview">Platform Overview</a>
                    <a href="#navigation">Navigating the Sidebar</a>
                    <a href="#roles">User Roles &amp; Permissions</a>
                    <a href="#first-login">Your First Login</a>
                    <a href="#whats-new">What's New in 3.1.0</a>
                    <a href="#language">Changing Your Language</a>
                    <a href="#dashboard-modules">Your Profile &amp; Dashboard</a>
                    <a href="#question-types">Phone &amp; VAT Question Types</a>

                    <h4>GRC — Quick Start</h4>
                    <a href="#grc-overview">What is GRC?</a>
                    <a href="#grc-getting-started">Getting Started</a>
                    <a href="#grc-step1">Step 1: Create Assessment</a>
                    <a href="#grc-step2">Step 2: Answer Questions</a>
                    <a href="#grc-step3">Step 3: Upload Evidence</a>
                    <a href="#grc-step4">Step 4: View Scores</a>
                    <a href="#grc-step5">Step 5: Generate Report</a>

                    <h4>GRC — Features</h4>
                    <a href="#grc-fairscore">CSF Maturity Score</a>
                    <a href="#grc-gaps">Gap Analysis</a>
                    <a href="#grc-frameworks">Frameworks</a>
                    <a href="#grc-controls">Internal Controls</a>
                    <a href="#grc-crosswalk">Framework Crosswalk</a>
                    <a href="#grc-evidence">Evidence Library</a>
                    <a href="#grc-policies">Policy Management</a>
                    <a href="#grc-audits">Audits &amp; Findings</a>
                    <a href="#grc-risks">Risk Register</a>
                    <a href="#grc-monitors">Continuous Monitors</a>
                    <a href="#grc-tasks">Task Inbox</a>
                    <a href="#grc-dashboard">GRC Dashboard</a>

                    <h4>TPRM Module</h4>
                    <a href="#tprm-overview">What is TPRM?</a>
                    <a href="#tprm-add-vendor">Adding a Vendor</a>
                    <a href="#tprm-lifecycle">Vendor Lifecycle</a>
                    <a href="#assessment-respondent">Assessment Respondent</a>
                    <a href="#assessment-stakeholder-copy">Send Assessment to Stakeholder</a>
                    <a href="#tprm-assessments">Vendor Assessments</a>
                    <a href="#assessment-forms">Assessment Forms &amp; AI Fill</a>
                    <a href="#tprm-action-plan">Vendor Action Plan</a>
                    <a href="#alternate-stakeholders">Alternate Stakeholders</a>
                    <a href="#tprm-srs">SRS Scoring</a>
                    <a href="#tprm-fair">FAIR Analysis</a>
                    <a href="#tprm-fourth-party">4th Party Risk</a>
                    <a href="#tprm-shadow-saas">Shadow SaaS</a>
                    <a href="#shadow-saas-requests">Shadow SaaS Requests</a>
                    <a href="#shadow-saas-privacy-alerts">Shadow SaaS Privacy Alerts</a>

                    <h4>Onboarding &amp; Procurement</h4>
                    <a href="#onboarding-workflow">Vendor Onboarding</a>
                    <a href="#custom-onboarding">Custom Onboarding Fields</a>
                    <a href="#ai-review">AI Review</a>
                    <a href="#procurement-cyber-status">Procurement Cyber Status</a>
                    <a href="#shadow-saas-grip">Grip Shadow SaaS Integration</a>
                    <a href="#posture-management-role">Posture Management Role (Grip)</a>
                    <a href="#shadow-saas-hero">Hero Shadow SaaS Integration</a>
                    <a href="#zscaler">Zscaler Blocking</a>
                    <a href="#breach-alerts">Breach / Cyber Alerts</a>

                    <h4>Legal: CCPA &amp; Contracts</h4>
                    <a href="#legal-overview">The Legal Section</a>
                    <a href="#legal-ccpa">CCPA Vendors</a>
                    <a href="#legal-contracts">Contracts (CLM)</a>
                    <a href="#legal-clm-create">Creating &amp; Finding Contracts</a>
                    <a href="#legal-clm-ai">Playbook, AI &amp; Runbooks</a>
                    <a href="#legal-clm-word">Word for the Web</a>
                    <a href="#legal-contract-portal">Secure Link</a>
                    <a href="#legal-nda">Self-Service NDAs</a>
                    <a href="#employee-ndas">Employee NDAs</a>
                    <a href="#legal-clm-final-review">Final Review</a>
                    <a href="#legal-clm-approval-rules">Approval Rules</a>
                    <a href="#legal-contract-signature">Electronic Signature</a>
                    <a href="#legal-clm-signing-authorities">Authorized Signers</a>
                    <a href="#legal-clm-docusign">DocuSign Connector</a>
                    <a href="#legal-clm-acrobat-sign">Acrobat Sign Connector</a>
                    <a href="#legal-clm-execution-evidence">Execution Evidence</a>
                    <a href="#legal-clm-renewals">Renewals &amp; Notices</a>
                    <a href="#legal-clm-insurance">Certificates of Insurance</a>
                    <a href="#legal-clm-terms">Effective Terms</a>
                    <a href="#legal-clm-obligations">Obligations after signature</a>
                    <a href="#legal-clm-credits">Service credits for downtime</a>
                    <a href="#legal-clm-library">Templates and approved clauses</a>
                    <a href="#legal-clm-term-search">Search contracts by term</a>
                    <a href="#legal-clm-access">Contract Access Policy</a>
                    <a href="#legal-clm-account-changes">Duties When Accounts Change</a>
                    <a href="#legal-clm-import">Importing Contracts</a>
                    <a href="#legal-clm-delete">Deleting a Contract</a>
                    <a href="#legal-clm-settings">CLM Settings</a>

                    <h4>Admin Portal</h4>
                    <a href="#admin-pages">Finding Your Way</a>
                    <a href="#admin-general">General Settings</a>
                    <a href="#admin-branding">Branding &amp; Theme</a>
                    <a href="#admin-super-admin">Super-Admin Tier</a>
                    <a href="#admin-users">User Management</a>
                    <a href="#admin-acl-groups">ACL Groups</a>
                    <a href="#admin-templates">Assessment Templates</a>
                    <a href="#admin-risk-scoring">Risk Scoring &amp; Maturity</a>
                    <a href="#workflow-rules">Workflow Rules</a>
                    <a href="#admin-ai-costs">AI Usage &amp; Costs</a>
                    <a href="#admin-email">Email Configuration</a>
                    <a href="#admin-saml">SAML / SSO</a>
                    <a href="#admin-ai">AI Integration</a>
                    <a href="#admin-backup">Large Database Backups</a>
                    <a href="#admin-updates">Updating the Platform</a>

                    <h4>Help &amp; Reference</h4>
                    <a href="#faq">FAQ</a>
                    <a href="#troubleshooting">Troubleshooting</a>
                    <a href="#glossary">Glossary</a>
                </nav>

