
                <!-- Print-only: Cover Page -->
                <div class="print-cover">
                    <img class="cover-logo" src="<?php echo e($logoUrl); ?>" alt="Logo">
                    <div class="cover-rule"></div>
                    <h1>平台文档</h1>
                    <div class="cover-edition">Governance, Risk &amp; Compliance &bull; Third Party Risk Management</div>
                    <div class="cover-version">版本 3.1.0</div>
                    <div class="cover-rule-bottom"></div>
                    <div class="cover-meta">
                        <strong>日期：</strong> <?php echo date('F j, Y'); ?><br>
                        <strong>分类：</strong> 仅供内部使用<br>
                        <strong>编制单位：</strong> GRC 管理团队
                    </div>
                </div>

                <!-- Print-only: Introduction & Purpose -->
                <div class="print-intro">
                    <h2>简介</h2>

                    <h3>目的</h3>
                    <p>本文档为 Fair TPRM &amp; GRC 平台提供全面的使用说明，既是用户指南，也是所有参与第三方风险管理、治理、风险评估及合规运营人员的参考手册。</p>
                    <p>目标读者包括 GRC 分析师、合规官、审计员、IT 安全人员、采购团队及系统管理员。无论您是首次进行合规评估，还是正在管理持续审计项目，本指南均提供所需的分步操作说明。</p>

                    <h3>范围</h3>
                    <p>本文档涵盖以下平台模块和功能：</p>
                    <ul>
                        <li><strong>TPRM 模块</strong>：第三方供应商引入、风险分层、安全评估、定量风险分析 (FAIR)、外部安全评分、泄露警报、第四方风险和 Shadow SaaS 发现</li>
                        <li><strong>法务</strong>：供应商的加州隐私 (CCPA) 范围界定，以及从初稿到签署、续约和终止的合同生命周期管理 (CLM)</li>
                        <li><strong>GRC 模块</strong>：跨多个框架（SOC 2、ISO 27001、PCI DSS、NIST CSF、CMMC、HIPAA、CIS Controls、NIST 800-171）的统一合规评估、内部控制、证据、政策、审计、风险登记册、持续监控和成熟度评分</li>
                        <li><strong>管理门户</strong>：系统配置、用户和组、品牌设置、电子邮件、单点登录、集成和 AI</li>
                    </ul>

                    <h3>如何使用本指南</h3>
                    <p>本指南按目录顺序编排。<strong>入门</strong>介绍导航、用户角色和首次登录。<strong>GRC</strong> 带您完成一次从创建到出具报告的合规评估。<strong>TPRM 模块</strong>和<strong>引入与采购</strong>介绍供应商风险管理。<strong>法务</strong>介绍 CCPA 和合同 (CLM)。<strong>管理门户</strong>介绍系统管理。</p>
                    <p>如果您是平台新用户，请先阅读<em>入门</em>部分，然后按照五步 GRC 快速入门指南操作。每个步骤均包含精确的逐步点击说明。</p>

                    <h3>文档约定</h3>
                    <p>本文档通篇使用以下约定：</p>
                    <ul>
                        <li><strong>粗体文本</strong>表示重要概念或强调内容</li>
                        <li><code>Code formatting</code>表示您输入的值或系统生成的引用</li>
                        <li>编号步骤列表表示需按顺序执行的操作流程</li>
                        <li>标注框提供提示、警告及重要背景信息</li>
                    </ul>
                </div>

                <!-- Print-only: Table of Contents (populated by JS) -->
                <div class="print-toc">
                    <h2>目录</h2>
                    <div id="tocBody"></div>
                </div>

                <!-- Main content body -->
                <div class="doc-body">

                <h1>平台文档</h1>
                <p class="doc-subtitle">Fair TPRM &amp; GRC Platform &mdash; 版本 3.1.0 &mdash; 最后更新：<?php echo date('F j, Y'); ?></p>

                <div style="margin-bottom:20px;">
                    <button class="btn-doc" id="printBtn">下载 PDF</button>
                </div>

<!-- old doc-toc removed — print-toc above now serves as the on-screen TOC -->


<!-- ================================================================
     GETTING STARTED
     ================================================================ -->
<div class="doc-section" id="overview">
    <h2>平台概述</h2>
    <p>本平台将供应商风险、合同和合规集中在一处：</p>
    <ul>
        <li><strong>TPRM（第三方风险管理）</strong> &mdash; 跟踪、评估和评分您的供应商和供货商，了解每个供应商对您组织带来的安全风险。</li>
        <li><strong>GRC（治理、风险与合规）</strong> &mdash; 管理合规框架（SOC 2、ISO 27001、PCI DSS、NIST CSF、CMMC、HIPAA、CIS Controls 等），通过统一问卷同时覆盖所有框架，跟踪内部控制，上传证据，管理策略，并运行审计。</li>
        <li><strong>法务（CCPA 和 CLM）</strong>：TPRM 内的两个可选模块。CCPA 模块找出处理加州居民个人信息的供应商，并跟踪其隐私差距。合同生命周期管理 (CLM) 保存合同、版本、审批、签名和续约。管理员在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中启用它们。请参阅<a href="#legal-overview">法务板块</a>。</li>
    </ul>
    <p>管理员还可访问<strong>管理门户</strong>，用于系统配置、用户管理、集成及维护。</p>

    <div class="callout callout-success">
        <strong>核心概念 &mdash; 一次评估，覆盖多个框架：</strong> GRC 模块使用<em>统一评估问卷</em>，涵盖 15 个安全领域共 173 个问题。您只需回答一次，平台将自动计算您对每个受支持框架（SOC 2、ISO 27001、PCI DSS 等）的合规百分比 &mdash; 无需重复工作。
    </div>
</div>

<div class="doc-section" id="navigation">
    <h2>侧边栏导航</h2>
    <p>左侧侧边栏是您的主要导航工具，按可折叠的模块和章节组织：</p>
    <ol class="steps">
        <li>顶部是您的公司徽标和 <span class="btn-label">搜索</span> 按钮。它会打开<strong>转到</strong>框，可按名称查找任何页面或设置。您也可以在任何位置按 <code>/</code> 或 <code>Ctrl+K</code>。</li>
        <li>如果您代表公司签署合同，接下来是 <span class="menu-label">待签署</span>，并显示等待您签署的合同数量。</li>
        <li>其下是两个可折叠的模块标题：<span class="menu-label">TPRM 模块</span> 和 <span class="menu-label">GRC 模块</span>。点击标题可展开或折叠。您的浏览器会记住哪些模块处于展开状态。</li>
        <li>每个模块内是可折叠的<strong>章节</strong>（例如“利益相关者”“法务”或“合规”）。点击章节标题即可查看其中的链接。管理员会在某些章节标题上看到齿轮图标，它会打开该区域的设置。</li>
        <li>底部是 <span class="menu-label">仪表板</span>、<span class="menu-label">个人资料</span>、<span class="menu-label">文档</span>（即本页，仅限管理员）和 <span class="menu-label">管理</span>（仅限管理员）。</li>
    </ol>
    <p>您只能看到您所在组允许的页面，因此您的侧边栏可能比下面各表列出的内容少。</p>

    <h3>TPRM 模块侧边栏结构</h3>
    <table class="doc-table">
        <tr><th>章节</th><th>包含的页面</th><th>内容说明</th></tr>
        <tr><td><strong>泄露 / 网络警报</strong></td><td>泄露警报</td><td>有关您的供应商的泄露和威胁信号</td></tr>
        <tr><td><strong>利益相关者</strong></td><td>供应商引入、新建请求</td><td>供应商列表，以及新供应商的表单</td></tr>
        <tr><td><strong>年度审查</strong></td><td>供应商审查</td><td>年度审查即将到期、已逾期或已完成的供应商</td></tr>
        <tr><td><strong>案例管理</strong></td><td>已开启案例、分配给我的、已关闭案例、即将到期的合同、网络安全待办</td><td>针对供应商的后续工作、即将到期的合同，以及网络团队的任务列表</td></tr>
        <tr><td><strong>采购</strong></td><td>合同、网络安全状态</td><td>随供应商归档的合同文件，以及每项网络审查的进展</td></tr>
        <tr><td><strong>法务</strong></td><td>合同 (CLM)、合同仪表板、CCPA 供应商</td><td>仅当管理员启用了这些模块时显示。请参阅<a href="#legal-overview">法务板块</a></td></tr>
        <tr><td><strong>模块</strong></td><td>FAIR 分析、SRS 评分、第四方风险、CVE 搜索、次级处理方、Shadow SaaS</td><td>风险分析、安全评级、供应链风险和发现的 SaaS 应用。连接 Grip 后会出现更多 Shadow SaaS 页面</td></tr>
        <tr><td><strong>供应商评估</strong></td><td>所有评估、待处理、进行中</td><td>发送给供应商的问卷</td></tr>
    </table>
    <p>仅属于利益相关者组的用户看到的菜单较短：仪表板、我的供应商、供应商任务、必需的年度审查和新建请求。</p>

    <h3>GRC 模块侧边栏结构</h3>
    <p>展开 <span class="menu-label">GRC 模块</span> 后，您会看到以下章节：</p>
    <table class="doc-table">
        <tr><th>章节</th><th>包含的页面</th><th>内容说明</th></tr>
        <tr><td><strong>合规</strong></td><td>GRC 仪表板、框架、内部控制、框架对照</td><td>您的合规态势概览、框架管理、控制措施库和跨框架映射</td></tr>
        <tr><td><strong>证据与监控</strong></td><td>证据库、持续监控</td><td>上传和管理合规证据；配置自动化合规检查</td></tr>
        <tr><td><strong>政策管理</strong></td><td>政策</td><td>创建、版本管理、批准和发布组织政策</td></tr>
        <tr><td><strong>评估与审计</strong></td><td>CSF 成熟度评分、评估问卷、任务收件箱、审计、风险登记册、差距</td><td>统一评估问卷、成熟度仪表板、审计及其发现项、风险和差距</td></tr>
    </table>
    <p>有关管理门户的页面，请参阅<a href="#admin-pages">在管理门户中查找内容</a>。</p>
</div>

<div class="doc-section" id="roles">
    <h2>用户角色与权限</h2>
    <p>用户被分配到一个或多个<strong>ACL 群组</strong>，该群组决定了其可查看和执行的操作。管理员通过 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> &rarr; <span class="btn-label">Groups</span> 按钮分配群组。</p>
    <table class="doc-table">
        <tr><th>群组</th><th>可执行操作</th></tr>
        <tr><td><strong>管理员</strong></td><td>所有模块、管理设置和用户管理。少数页面仅供超级管理员使用，请参阅<a href="#admin-super-admin">超级管理员账户层级</a></td></tr>
        <tr><td><strong>网络 TPRM</strong></td><td>对供应商风险的完全访问权限：创建和编辑供应商、运行评估、FAIR 分析、评分。可阅读和评论合同。在管理门户中：工作流规则、模板生成器和字段参考</td></tr>
        <tr><td><strong>Cyber GRC</strong></td><td>GRC 模块完全访问权限 &mdash; 管理框架、运行评估、上传证据、管理策略、运行审计、管理风险</td></tr>
        <tr><td><strong>GRC Contributors</strong></td><td>有限 GRC 访问权限 &mdash; 完成分配的任务、提供证据、回答分配的评估问题，以及查看分配给您的整改计划和风险</td></tr>
        <tr><td><strong>Auditor</strong></td><td>TPRM 和 GRC 模块的<strong>只读访问权限</strong> &mdash; 可查看所有内容、下载证据和生成报告，但无法创建、编辑或删除。在供应商页面上，这包括文档、评估和案例管理；每次下载都会记录。</td></tr>
        <tr><td><strong>采购</strong></td><td>创建和管理供应商引入请求、上传供应商文件、跟进网络审查，以及向法务提交合同请求</td></tr>
        <tr><td><strong>法务</strong></td><td>与采购相同的供应商访问权限，外加 CCPA 供应商、发送法务评估并审查其差距、管理合同 (CLM)，为谈判阅读供应商的 FAIR 和 SRS 详情，以及对供应商执行 FAIR 分析（每人只能编辑自己的分析）</td></tr>
        <tr><td><strong>签署授权人</strong></td><td>仅在 CLM 启用时：当法务指派时，在应用内代表公司签署合同。请参阅<a href="#legal-clm-signing-authorities">签署授权人</a></td></tr>
        <tr><td><strong>Stakeholder</strong></td><td>查看自己的供应商请求并响应分配给他们的任务。在供应商页面上，他们看不到“评估”、“风险”、“文档”和“子处理方”选项卡。</td></tr>
        <tr><td><strong>Posture Management</strong></td><td>仅在已连接 Grip 时可用：查看管理员授予的已连接 SaaS 租户的影子 SaaS <strong>态势管理</strong>和 <strong>ITDR</strong>，并为其发现<strong>申请</strong>豁免。请参阅<a href="#posture-management-role">态势管理角色</a>。</td></tr>
    </table>

    <div class="callout callout-info">
        <strong>要在侧边栏中看到 GRC 模块：</strong>您必须属于 <strong>Administrator</strong>、<strong>Cyber GRC</strong> 或 <strong>Auditor</strong> 群组。如果您在侧边栏中看不到 GRC 模块，请联系管理员将您添加到上述群组之一。GRC Contributors 看到的 GRC 菜单较短：任务收件箱、评估问卷和风险登记册。
    </div>
</div>

<div class="doc-section" id="first-login">
    <h2>首次登录</h2>
    <ol class="steps">
        <li>打开网络浏览器，导航到您的平台 URL（例如 <code>https://tprm.yourcompany.com</code>）。</li>
        <li>输入管理员提供的<span class="field-label">用户名</span>和<span class="field-label">密码</span>。</li>
        <li>如果您的账户已启用双因素身份验证（TOTP），请打开您的身份验证器应用（Google Authenticator、Microsoft Authenticator 等），并在提示时输入 6 位数字代码。</li>
        <li>您将进入<strong>仪表盘</strong>。顶部栏显示"欢迎，[您的姓名]"，并附有 Admin（如果您是管理员）、Profile 和 Logout 的链接。</li>
        <li>查看左侧侧边栏。如果您属于 <strong>Administrator</strong>、<strong>Cyber GRC</strong> 或 <strong>Auditor</strong> 群组，侧边栏中将显示 <span class="menu-label">GRC Module</span>。点击它可展开 GRC 导航。GRC Contributors 也能看到它，但页面列表较短。</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/dashboard.png" alt="The platform dashboard after logging in" loading="lazy">
        <figcaption><strong>仪表盘。</strong>登录后即进入此页面。顶部栏（右上角）有 <strong>Profile</strong> 和 <strong>Logout</strong>；如果您是管理员，还有 <strong>Admin</strong>。左侧侧边栏是您的主菜单，卡片显示您所属群组可以打开的模块。</figcaption>
    </figure>
</div>


<!-- ================================================================
     3.1.0 版新功能
     ================================================================ -->
<div class="doc-section" id="whats-new">
    <h2>3.1.0 版新功能</h2>
    <p>3.1.0 版将平台迁移到新的操作系统和数据库服务器，并扩展了<strong>合同管理 (CLM)</strong>。每一项都链接到本指南中的完整操作说明。</p>
    <table class="doc-table">
        <tr><th>新功能</th><th>功能说明</th><th>适用对象</th></tr>
        <tr><td><strong><a href="#admin-updates">Ubuntu 26.04 LTS 和 MariaDB 11.8</a></strong></td><td>新的操作系统和数据库服务器。请在主机上升级，并先备份：数据库升级无法撤销。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#admin-acl-groups">自定义访问控制群组</a></strong></td><td>创建您自己的 ACL 群组，从现有群组克隆权限，并按模块设置只读或读/写权限。随附的群组受到保护。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#admin-templates">评估模板构建器</a></strong></td><td>新的问题类型（多选、电话、VAT）、模板驱动的证书说明、按角色控制的字段访问，以及默认隐藏的已停用模板。</td><td>管理员、Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">可自定义的风险评分</a></strong></td><td>重命名风险级别、调整评分阈值、选择自定义颜色，并重新标记所有五个可能性级别、五个影响级别和七个风险类别，以匹配您已批准的风险矩阵。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">可配置的成熟度模型（SSE-CMM / CMMI）</a></strong></td><td>选择 4 级或 5 级成熟度量表，重命名每个级别，并应用一键 SSE-CMM 预设。当功能关闭时，默认的 4 级量表完全不变。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#workflow-rules">工作流规则</a></strong></td><td>当供应商获得批准时自动触发评估和其他操作。设置条件（始终、按层级），添加多个目标，并构建多步骤链。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-acrobat-sign">Adobe Acrobat Sign 连接器</a></strong></td><td>通过您自己的 Acrobat Sign 账户发送锁定的版本；已签署副本及其审计报告会返回到合同中。</td><td>法务、管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-import">导入已签署合同</a></strong></td><td>使用 ZIP 或 CSV 文件将已签署的合同从其他系统迁移过来，检查预览，然后激活它们。</td><td>法务、管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-terms">生效条款</a></strong></td><td>查看在所选日期由哪份协议的条款约束某份合同，并附引文段落。</td><td>法务、采购</td></tr>
        <tr><td><strong><a href="#legal-clm-access">临时读取权限</a></strong></td><td>让某一个人阅读某一份合同直至某个日期，最长不超过 30 天。</td><td>法务、采购、管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-delete">删除合同</a></strong></td><td>必须有两人同意，并保留删除记录。</td><td>法务、管理员</td></tr>
        <tr><td><strong><a href="#admin-users">已离职用户</a></strong></td><td>移除某人时，会列出其负责的所有事项，并可将其移交给他人。</td><td>管理员</td></tr>
    </table>

    <h3>2.6.2 和 3.0.1 中新增</h3>
    <table class="doc-table">
        <tr><th>新功能</th><th>功能说明</th><th>适用对象</th></tr>
        <tr><td><strong><a href="#legal-ccpa">CCPA 供应商</a></strong></td><td>查找属于《加州消费者隐私法》范围的供应商，发送 CCPA 问卷并跟踪差距。</td><td>法务、网络 TPRM、管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-docusign">DocuSign 连接器</a></strong></td><td>通过您自己的 DocuSign 账户发送锁定的版本；完成的 PDF 会被取回、检查并归档，合同变为“已签署”。</td><td>Legal、管理员</td></tr>
        <tr><td><strong><a href="#admin-super-admin">超级管理员层级</a></strong></td><td>独立的超级管理员层级；只有超级管理员可以创建、编辑或删除其他管理员账户，从而防止权限提升。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#admin-ai-costs">AI 使用与成本</a></strong></td><td>按平台追踪令牌使用量，输入每千令牌费率，设置月度 USD 预算限额——达到限额时自动暂停 AI 功能。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#alternate-stakeholders">备用利益相关者</a></strong></td><td>为供应商分配一个备用利益相关者。备用人员拥有与主要人员相同的查看和任务访问权限，但不能重新分配利益相关者、移交供应商或管理其他备用人员。</td><td>Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-renewals">续约与通知</a></strong></td><td>通知截止日、续约决定、电子邮件提醒、通知函以及通知已发送的证明。</td><td>法务、采购</td></tr>
        <tr><td><strong><a href="#legal-clm-ai">手册、AI 审查和运行手册</a></strong></td><td>对照法务自身的立场检查合同、就合同提问，并以修订形式添加缺失的保护条款。</td><td>法务</td></tr>
        <tr><td><strong><a href="#legal-clm-insurance">保险证明</a></strong></td><td>向供应商索取其保险证明，并与合同要求的保障进行比较。</td><td>法务</td></tr>
        <tr><td><strong><a href="#tprm-srs">更多安全评级来源</a></strong></td><td>Bitsight、SecurityScorecard 和 Black Kite 可提供供应商评分。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#navigation">搜索框和设置主页</a></strong></td><td>按 <code>/</code> 或 <code>Ctrl+K</code> 查找任何页面。管理设置按区域分组。</td><td>所有人</td></tr>
        <tr><td><strong><a href="#dashboard-modules">深色模式</a></strong></td><td>浅色、深色或跟随您的设备。</td><td>所有人</td></tr>
        <tr><td><strong><a href="#language">语言设置</a></strong></td><td>支持 8 种语言使用平台。每位用户自行选择语言；管理员决定哪些语言可用。</td><td>全体用户</td></tr>
        <tr><td><strong><a href="#onboarding-workflow">采购入驻与供应商 ID</a></strong></td><td>供应商页面上的 Submit for Review 按钮要求采购入驻为“是”且有有效的供应商 ID（VID）。通过引入表单提交的请求两者都不需要。</td><td>Procurement、Stakeholders</td></tr>
        <tr><td><strong><a href="#ai-review">供应商 AI 审查</a></strong></td><td>为使用 AI 服务的供应商提供专属审查状态，以及"强制 AI 审查"操作。</td><td>Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#procurement-cyber-status">采购网络安全状态</a></strong></td><td>实时页面，显示正在审查中的供应商，以及网络安全团队与采购部门共享的持续更新历史记录，并提供每周电子邮件摘要。</td><td>Procurement、Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-grip">Grip 影子 SaaS 集成</a></strong></td><td>自动发现整个组织使用的 SaaS 应用，并将其纳入影子 SaaS 列表。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#posture-management-role">态势管理角色（Grip）</a></strong></td><td>仅针对所选的已连接 SaaS 租户向用户授予 Shadow SaaS 态势管理和 ITDR，豁免请求由管理员批准。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#shadow-saas-hero">Hero 影子 SaaS 集成</a></strong></td><td>替代影子 SaaS 提供商：从 HERO Security 发现供应商和安全问题，并将其纳入同一影子 SaaS 列表。Grip 和 Hero 互斥 &mdash; 只能使用其中之一。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#zscaler">Zscaler 封锁</a></strong></td><td>一键直接在 Zscaler 中封锁未授权应用的网络域名。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#admin-updates">应用内更新</a></strong></td><td>在管理门户内检查您的注册表是否有更新版本，并查看升级步骤。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#question-types">电话和 VAT 问题类型</a></strong></td><td>新的评估/入驻字段类型：带国家代码和国旗选择器的电话号码（自动格式化），以及带二次输入确认并可对欧盟官方 VIES 服务进行实时验证的欧盟 VAT 号码。</td><td>全体用户</td></tr>
        <tr><td><strong><a href="#question-types">供应商数据与搜索改进</a></strong></td><td>在每个供应商记录上存储 VAT 号码（在供应商页面显示，并附有"添加 VAT"快捷方式），支持在快速搜索中按 VAT 号码查找供应商，以及更清晰的采购入驻评分横幅。</td><td>Procurement、Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-backup">大型数据库备份</a></strong></td><td>备份和恢复功能现在支持数 GB 大小的数据库和超大记录，不会超时。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#assessment-forms">评估表单与 AI 自动填充</a></strong></td><td>将评估下载为可填写的 PDF 或 Excel 工作簿，将填写完成的文件导入回系统，并且——在配置了 AI 提供商的情况下——根据供应商当前的证书自动填充答案。</td><td>Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#assessment-respondent">评估受访者</a></strong></td><td>为供应商指定专用的问卷受访者；后续所有评估将发送至该联系人，而不是主要供应商电子邮件。</td><td>Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">将评估发送给利益相关者</a></strong></td><td>在发送评估时同时向供应商的利益相关者（主要及备用）发送副本，使内部团队无需手动登录即可了解评估状态。</td><td>Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#tprm-action-plan">供应商行动计划</a></strong></td><td>针对供应商安排后续行动（联系、发送评估、强制年度审查），并附带截止日期、负责人、电子邮件提醒和状态备注。</td><td>Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#custom-onboarding">自定义入驻字段与自定义数据</a></strong></td><td>在供应商上采集额外的、组织特定的字段，可按角色控制可见性，在自定义数据标签页中编辑，并在 CSV 导出和 API 中读取。</td><td>管理员、Cyber TPRM</td></tr>
        <tr><td><strong><a href="#breach-alerts">违规/网络安全警报</a></strong></td><td>供应链违规信息源（包括 Grip 事件），带受影响用户的下钻查看，以及批量确认/误报/删除。</td><td>Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Shadow SaaS 请求</a></strong></td><td>在 FairTPRM 内直接提交忽略理由；管理员批准/拒绝/否决，决定自动同步回 Grip。</td><td>管理员、所有用户</td></tr>
        <tr><td><strong><a href="#shadow-saas-privacy-alerts">Shadow SaaS 隐私警报</a></strong></td><td>当应用的 AI 评估隐私风险等级上升时，向指定收件人发送电子邮件通知——可配置为任何上升或仅升至高风险时触发。</td><td>管理员</td></tr>
        <tr><td><strong><a href="#workflow-rules">工作流规则</a></strong></td><td>当供应商获批或完成评估时自动创建后续评估，可始终创建，或仅在给出特定答复时创建。</td><td>管理员、网络 TPRM</td></tr>
        <tr><td><strong><a href="#legal-ccpa">CCPA 供应商</a></strong></td><td>找出属于《加州消费者隐私法》(CCPA) 范围的供应商，向法务组发送邮件，发送 CCPA 问卷并跟踪差距。</td><td>Legal、Cyber TPRM、管理员</td></tr>
        <tr><td><strong><a href="#legal-contracts">合同 (CLM)</a></strong></td><td>从“受理”到“已签署”的合同状态，每个版本原样保存，Word 修订对比稿，检测未使用修订模式所做的更改，批准或驳回合同相对方的修改，内部批注，可选的 AI 审查，以及防篡改日志。</td><td>Legal、Procurement</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">Shadow SaaS 请求</a></strong></td><td>向使用未经批准应用的人员发送电子邮件，让他们说明使用方式，然后批准、入驻或拒绝该应用。</td><td>管理员、网络 TPRM</td></tr>
        <tr><td><strong><a href="#legal-contract-signature">电子签名</a></strong></td><td>将锁定的版本发送签署：邮件验证码、同意、打开 PDF、输入姓名；系统会添加完成证书并为 PDF 加盖印章，还可选择添加可信时间戳。</td><td>Legal</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">向利益相关者发送评估</a></strong></td><td>可选择向利益相关者和备用负责人发送评估邮件的副本。</td><td>网络 TPRM、管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-account-changes">账户变更时的合同职责</a></strong></td><td>当人员被停用、删除或失去角色时，其审批、负责人身份和签名会进入法务的队列；不会自动重新分配任何内容。</td><td>Legal、管理员</td></tr>
        <tr><td><strong><a href="#legal-clm-approval-rules">审批规则和步骤</a></strong></td><td>按合同类型和价值制定的规则指定在版本锁定或发送签署之前必须由谁审批，最多五个有序步骤。</td><td>Legal</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>如何知道我使用的是哪个版本？</strong>管理员可以转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">版本</span> 查看已安装版本。本指南介绍的是 <strong>v3.1.0</strong>。请参阅<a href="#admin-updates">更新平台</a>。
    </div>
</div>

<div class="doc-section" id="language">
    <h2>更改语言</h2>
    <p>平台界面支持 <strong>8 种语言</strong>显示。每位用户自行选择语言 &mdash; 更改仅影响<em>您自己</em>的界面，不影响其他人。您的选择在每次登录后都会被记住。</p>

    <h3>可用语言</h3>
    <table class="doc-table">
        <tr><th>语言</th><th>菜单中显示为</th></tr>
        <tr><td>英语</td><td>English</td></tr>
        <tr><td>西班牙语</td><td>Espa&ntilde;ol (Spanish)</td></tr>
        <tr><td>意大利语</td><td>Italiano (Italian)</td></tr>
        <tr><td>乌克兰语</td><td>&#1059;&#1082;&#1088;&#1072;&#1111;&#1085;&#1089;&#1100;&#1082;&#1072; (Ukrainian)</td></tr>
        <tr><td>中文（简体）</td><td>&#20013;&#25991; (&#31616;&#20307;), Chinese (Simplified)</td></tr>
        <tr><td>印地语</td><td>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368; (Hindi)</td></tr>
        <tr><td>法语</td><td>Fran&ccedil;ais (French)</td></tr>
        <tr><td>葡萄牙语</td><td>Portugu&ecirc;s (Portuguese)</td></tr>
    </table>
    <p class="callout callout-info" style="margin-top:0;"><strong>您的列表中仅显示管理员已开启的语言。</strong>英语始终可用，无法关闭。</p>

    <h3>分步更改语言</h3>
    <ol class="steps">
        <li>点击任意页面右上角的 <span class="menu-label">Profile</span>。</li>
        <li>在个人资料页面，向下滚动至 <span class="field-label">Language Preference</span> 卡片。</li>
        <li>点击 <span class="field-label">Language</span> 下拉菜单，选择您的语言。若要恢复管理员为所有人设置的语言，请选择 <strong>System default</strong>。</li>
        <li>点击 <span class="btn-label">Update Language</span>。页面重新加载后，菜单、按钮和标签将以您选择的语言显示。</li>
    </ol>
    <figure class="doc-figure narrow">
        <img src="app/docs/profile-language-card.png" alt="Language Preference card on the Profile page" loading="lazy">
        <figcaption><strong>Profile &rarr; Language Preference。</strong>选择一种语言，然后点击 <strong>Update Language</strong>。选择 <em>System default</em> 将移除您的个人语言偏好。</figcaption>
    </figure>

    <h3>管理员：选择可用语言</h3>
    <p>管理员可决定<strong>默认语言</strong>（用于全新用户和登录前的登录页面），以及允许所有人选择的语言。</p>
    <ol class="steps">
        <li>前往 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span>。</li>
        <li>找到 <span class="field-label">Default Language</span> 下拉菜单，选择组织范围的默认语言。</li>
        <li>在 <span class="field-label">Enabled Languages</span> 下，勾选您希望开放的语言。（英语始终处于勾选状态，无法禁用。）</li>
        <li>点击 <span class="btn-label">Save Configuration</span>。</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-general-language.png" alt="Default Language and Enabled Languages settings in Admin General" loading="lazy">
        <figcaption><strong>Admin &rarr; General。</strong>设置 <strong>Default Language</strong> 并勾选用户可选的 <strong>Enabled Languages</strong>。</figcaption>
    </figure>

    <div class="callout callout-warning">
        <strong>注意事项：</strong>只要您的语言存在对应翻译，界面就会以该语言显示；尚未翻译的字符串会回退为英文，因此您偶尔仍可能看到英文标签。您或您的供应商输入的内容（供应商名称、备注、上传的文件名、自由文本答案）始终按输入的原样显示。在配置了 AI 提供商的情况下，供应商评估<em>问题</em>可在显示时自动翻译（请参阅 <a href="#admin-ai">AI 集成</a>）；如果没有配置，问题将保持其撰写时的语言。存储的答案值始终保持英文，以确保评分和报告在所有语言中保持一致。
    </div>
</div>

<div class="doc-section" id="dashboard-modules">
    <h2>您的个人资料：仪表板模块和外观</h2>
    <p>在侧边栏底部或顶部栏中打开 <span class="menu-label">个人资料</span>。您在此处所做的更改只影响您自己的账户。</p>
    <h3>仪表板模块</h3>
    <p>在 <span class="field-label">仪表板模块</span> 卡片上，为您的仪表板最多勾选 10 个模块，然后点击 <span class="btn-label">保存模块</span>。仅列出您有权访问的模块：</p>
    <ul>
        <li>FAIR 风险分析、SRS 评分</li>
        <li>供应商引入、供应商评估、年度审查、合同、网络安全待办</li>
        <li>GRC 合规</li>
        <li>态势管理（仅当连接了 Grip 时）</li>
        <li>系统管理（管理员）</li>
    </ul>
    <h3>浅色或深色</h3>
    <p>在 <span class="field-label">外观</span> 卡片上选择 <span class="field-label">跟随系统</span>（默认，跟随您的设备）、<span class="field-label">浅色</span> 或 <span class="field-label">深色</span>，然后点击 <span class="btn-label">保存外观</span>。</p>
    <h3>个人资料图片</h3>
    <p>在 <span class="field-label">个人资料图片</span> 卡片上，您可以添加不超过 10 MB 的 JPEG、PNG 或 WebP 图片。图片会裁剪成小正方形，照片中隐藏的信息（例如地点）会被删除，已登录的人员会在您的姓名旁看到圆形图片。您可以随时将其移除。</p>
</div>


<!-- ================================================================
     PHONE & VAT QUESTION TYPES + VENDOR DATA IMPROVEMENTS
     ================================================================ -->
<div class="doc-section" id="question-types">
    <h2>电话和 VAT 问题类型</h2>
    <p><strong>模板生成器</strong>（<span class="menu-label">管理</span> &rarr; <span class="menu-label">模板生成器</span>）提供两种问题类型，可用整洁一致的格式采集联系信息和税务详情。它们可用于任何评估或引入模板，并且与其他问题一样，可以映射到供应商字段，使答复自动写入供应商记录。</p>

    <h3>电话</h3>
    <p><strong>Phone</strong> 类型在号码输入框旁显示带国旗和区号的国家选择器。美国排在首位，其余国家按字母顺序排列。无论输入何种格式——<code>314-444-5544</code>、<code>(314)&nbsp;444-5544</code> 或 <code>3144445544</code>——号码均以统一的国际格式存储（例如，选择美国国旗并输入 <code>3144445544</code> 后存储为 <code>+13144445544</code>）。默认供应商入驻申请表已将主要联系人的电话号码字段更新为此类型，评估<strong>证明</strong>电话字段也同样使用该类型。</p>

    <h3>VAT（欧盟 VAT 编号）</h3>
    <p><strong>VAT</strong> 类型用于欧洲增值税编号。为防止输入错误，需<strong>输入两次</strong>，且两次输入必须匹配才能保存。编号以统一格式存储（大写，无空格或标点 &mdash; 例如 <code>DE123456789</code>）。</p>
    <ul>
        <li><strong>免费实时验证。</strong>输入完成后，平台将通过官方 <strong>EU VIES</strong> 服务（欧盟委员会增值税信息交换系统）验证该编号。VIES 免费使用，无需注册账户，并反映各成员国的实时注册信息。</li>
        <li><strong>仅作提示，不阻止保存。</strong>若 VIES 无法确认该编号，数据仍会保存 &mdash; 系统只会提示您仔细核对。若 VIES 暂时响应缓慢或某国注册机构暂时不可用，编号会被保存，并提示您稍后进行验证。</li>
        <li><strong>按需查看详情。</strong>当 VIES 确认编号后，旁边将出现信息图标（&#9432;）。点击后可展开面板，显示 VIES 返回的已注册公司名称和地址。</li>
    </ul>
    <div class="callout callout-info">
        <strong>将 VAT 映射到供应商记录。</strong>专用 <code>vat_number</code> 字段可用，因此映射到该字段的 VAT 问题答案将存储在供应商记录上。在模板构建器中选择 VAT 问题类型时，此映射会自动为您选定。
    </div>

    <h3>供应商页面上的 VAT</h3>
    <p>供应商的 VAT 编号显示在供应商页面（标题为“供应商仪表板”）的<strong>供应商信息</strong>卡片中。如果尚无 VAT 记录，将显示 <strong>&ldquo;+ Add VAT&rdquo;</strong> 按钮，点击后直接进入编辑模式并聚焦于 VAT 字段。</p>

    <h3>按 VAT 编号查找供应商</h3>
    <p>平台右上角的<strong>快速搜索</strong>框现在也支持按 VAT 编号匹配，与供应商名称、域名和利益相关者并列。供应商自身名称、域名或 VAT 编号的直接匹配项始终优先显示。</p>

    <h2>采购入驻评分横幅</h2>
    <p>当供应商的<strong>采购入驻</strong>状态设置为<strong>否</strong>时，现在将显示横幅，明确说明<em>在供应商完成采购入驻之前，自动供应商评分功能已禁用</em>。该横幅同时显示在供应商页面和相应评估问题下方，并随答案变更即时更新。</p>

    <h2>提交评估：首先检查必填字段</h2>
    <p>当供应商点击评估的<strong>提交</strong>按钮时，平台现在会在要求填写提交者证明信息<em>之前</em>先检查所有必填问题是否已回答。此前，缺少答案的情况只会在填写证明信息后才被报告，导致需要重新填写。</p>
</div>


<!-- ================================================================
     GRC MODULE - COMPREHENSIVE DOCUMENTATION
     ================================================================ -->
<div class="doc-section" id="grc-overview">
    <h2>GRC 模块：什么是治理、风险与合规？</h2>
    <p><strong>GRC</strong> 代表<strong>治理、风险与合规</strong>（Governance, Risk, and Compliance）。它是确保您的组织满足法规要求、遵循安全最佳实践、管理风险，并能向审计员和监管机构证明合规性的实践体系。</p>

    <p>GRC 模块帮助您：</p>
    <ul>
        <li><strong>评估安全成熟度</strong> &mdash; 使用单一统一问卷，同时映射到多个合规框架</li>
        <li><strong>跟踪合规性</strong> &mdash; 针对 SOC 2、ISO 27001、PCI DSS、NIST CSF、CMMC、HIPAA、CIS Controls 等框架</li>
        <li><strong>管理内部控制</strong> &mdash; 记录您的组织已实施的安全措施</li>
        <li><strong>收集和存储证据</strong> &mdash; 上传截图、配置导出文件、策略文档和证书以证明合规性</li>
        <li><strong>管理策略</strong> &mdash; 创建、版本控制、审批并发布组织安全策略</li>
        <li><strong>运行审计</strong> &mdash; 规划审计、记录发现、分配整改任务并跟踪关闭进度</li>
        <li><strong>跟踪风险</strong> &mdash; 维护包含可能性/影响评分和处置计划的风险登记册</li>
        <li><strong>持续监控</strong> &mdash; 设置按计划验证合规控制的自动检查</li>
    </ul>

    <div class="callout callout-warning">
        <strong>重要概念 &mdash; 统一问题：</strong>平台包含 <strong>173 个统一安全问题</strong>，组织为 <strong>15 个安全领域</strong>（治理、身份与访问管理、数据安全、网络安全等）。每个问题均预先映射到多个合规框架的具体要求。回答一次问题后，答案将自动应用于该问题映射的所有框架，无需分别针对 SOC 2、ISO 27001 和 PCI DSS 重复回答相同问题。
    </div>
</div>


<div class="doc-section" id="grc-getting-started">
    <h2>GRC 入门 &mdash; 快速入门指南</h2>
    <p>如果您是 GRC 模块的新用户，请按顺序执行以下步骤。完成后，您将获得一份涵盖所有框架评分的完整合规评估。</p>

    <div class="callout callout-info">
        <strong>前提条件：</strong><br>
        &bull; 您必须以 <strong>Administrator</strong> 或 <strong>Cyber GRC</strong> 群组的用户身份登录<br>
        &bull; 您必须能在左侧侧边栏看到 <span class="menu-label">GRC Module</span><br>
        &bull; 如果您看不到它，请让管理员将您分配到 Cyber GRC 组（管理 &rarr; 用户 &rarr; 点击您姓名旁的“组”按钮 &rarr; 勾选“Cyber GRC” &rarr; 保存分配）
    </div>

    <p>推荐的工作流程为：</p>
    <ol>
        <li><strong>创建评估</strong> &mdash; 定义合规审查的范围和目的</li>
        <li><strong>回答问题</strong> &mdash; 逐一完成 173 个统一问题，为每个问题评定成熟度等级</li>
        <li><strong>上传证据</strong> &mdash; 附上证明您答案的文档、截图和文件</li>
        <li><strong>查看评分</strong> &mdash; 在框架页面检查您的合规百分比</li>
        <li><strong>生成报告</strong> &mdash; 为审计员创建详细的按框架合规报告</li>
    </ol>
    <p>以下将详细说明每个步骤。</p>
</div>


<div class="doc-section" id="grc-step1">
    <h2>第 1 步：创建第一个评估</h2>
    <p><strong>评估</strong>是对您组织的合规审查，代表您回答安全问题、记录成熟度评级和收集证据的某一时间点评估。可将其理解为"合规快照"。</p>

    <h3>如何创建新评估</h3>
    <ol class="steps">
        <li>在左侧侧边栏中，点击 <span class="menu-label">GRC Module</span> 展开它。</li>
        <li>点击 <span class="menu-label">Assessment &amp; Audit</span> 章节展开它。</li>
        <li>点击 <span class="menu-label">Assessment Questionnaire</span>，打开主评估页面。</li>
        <li>在页面顶部，您将看到 <span class="btn-label">New Assessment</span> 按钮。点击它。</li>
        <li>将出现一个表单。填写以下字段：
            <ul>
                <li><span class="field-label">Title</span> &mdash; 为您的评估起一个描述性名称。示例：<code>2026 Annual Security Assessment - ACME Corp</code></li>
                <li><span class="field-label">Description</span> &mdash; 可选。简短说明本次评估的用途。</li><li><span class="field-label">Type</span> &mdash; 选择评估类型：
                    <ul>
                        <li><strong>Initial</strong> &mdash; 您的首次评估（建议新用户选择）</li>
                        <li><strong>Periodic</strong> &mdash; 定期重复评估（例如年度审查）</li>
                        <li><strong>Targeted</strong> &mdash; 针对特定领域的专项评估</li>
                        <li><strong>Pre-Audit</strong> &mdash; 正式审计前的准备评估</li>
                        <li><strong>Certification</strong> &mdash; 用于认证目的的评估（例如 SOC 2 Type II）</li>
                    </ul>
                </li>
                <li><span class="field-label">Scope</span> &mdash; 选择或描述组织范围，定义正在评估的组织部分（例如"所有 IT 系统"或"云基础设施"）。</li>
                <li><span class="field-label">首席审计员</span>：选择主持本次评估的人员。下拉列表仅显示管理员组或 Cyber GRC 组中的用户。账户已停用的主审计员会保持选中状态，直到您选择其他人。</li>
                <li><span class="field-label">计划开始</span> 和 <span class="field-label">计划结束</span>：您计划开始和完成的时间。</li>
            </ul>
        </li>
        <li>点击 <span class="btn-label">Create Assessment</span>。</li>
        <li>您的新评估以 <span class="status-label">Draft</span>（草稿）状态创建，现在可以开始回答问题了。</li>
    </ol>

    <div class="example-box">
        <strong>示例：</strong>您正在进行组织的首次年度安全审查。<br><br>
        &bull; 标题：<code>2026 Annual Security Assessment</code><br>
        &bull; 类型：<code>Initial</code><br>
        &bull; 范围：<code>All Corporate IT Systems</code><br>
        &bull; 主审计员：<code>Jane Smith</code><br>
        &bull; 开始日期：<code>March 1, 2026</code><br>
        &bull; 结束日期：<code>April 30, 2026</code>
    </div>

    <h3>评估状态</h3>
    <table class="doc-table">
        <tr><th>状态</th><th>含义</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>评估已创建但尚未开始工作，可以回答问题。</td></tr>
        <tr><td><span class="status-label">In Progress</span></td><td>进行中的评估 &mdash; 团队成员正在回答问题和上传证据。</td></tr>
        <tr><td><span class="status-label">Under Review</span></td><td>所有问题已回答 &mdash; 主审计员或验证人正在审查回复。</td></tr>
        <tr><td><span class="status-label">Completed</span></td><td>评估已完成。已完成的评估无法删除。</td></tr>
        <tr><td><span class="status-label">Archived</span></td><td>已存档的历史评估，不再活跃。点击 <span class="btn-label">Unarchive</span> 可将其恢复到归档前的状态。</td></tr>
    </table>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment.png" alt="Assessment list on the Assessment Questionnaire page" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Assessment Questionnaire。</strong>所有评估均以参考编号、标题、类型、状态、主审计员、当前 CSF 评分和合规百分比及计划日期列出。使用 <span class="btn-label">New Assessment</span> 开始新评估，或使用 <span class="btn-label">Open</span> 继续填写现有评估。顶部的状态选项卡可过滤列表。</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step2">
    <h2>第 2 步：回答评估问题</h2>
    <p>创建评估后，您需要回答 173 个统一安全问题，每个问题属于 15 个安全领域之一。</p>

    <h3>15 个安全领域</h3>
    <table class="doc-table">
        <tr><th>代码</th><th>领域名称</th><th>问题数</th><th>涵盖内容</th></tr>
        <tr><td><code>GOV</code></td><td>Governance &amp; Leadership</td><td>12</td><td>安全项目领导力、战略、预算、董事会报告</td></tr>
        <tr><td><code>IAM</code></td><td>Identity &amp; Access Management</td><td>14</td><td>用户账户、身份验证、访问控制、特权访问</td></tr>
        <tr><td><code>DSP</code></td><td>Data Security &amp; Privacy</td><td>12</td><td>数据分类、加密、隐私、数据丢失防护</td></tr>
        <tr><td><code>EPS</code></td><td>Endpoint &amp; Platform Security</td><td>10</td><td>笔记本电脑、服务器、移动设备、补丁管理、EDR</td></tr>
        <tr><td><code>NET</code></td><td>Network Security</td><td>11</td><td>防火墙、分段、VPN、DNS 安全、Wi-Fi</td></tr>
        <tr><td><code>APS</code></td><td>Application Security</td><td>10</td><td>安全开发、代码审查、API 安全、WAF</td></tr>
        <tr><td><code>OPS</code></td><td>Security Operations</td><td>12</td><td>SIEM、日志记录、监控、漏洞扫描、SOC</td></tr>
        <tr><td><code>INC</code></td><td>Incident Management</td><td>10</td><td>事件响应计划、桌面演练、违规通知</td></tr>
        <tr><td><code>SCM</code></td><td>Supply Chain &amp; Third Party</td><td>10</td><td>供应商管理、供应链风险、合同</td></tr>
        <tr><td><code>PHY</code></td><td>Physical &amp; Environmental</td><td>8</td><td>数据中心、门禁卡、闭路电视、环境控制</td></tr>
        <tr><td><code>HRS</code></td><td>Human Resources Security</td><td>10</td><td>背景调查、安全培训、离职程序</td></tr>
        <tr><td><code>BCP</code></td><td>Business Continuity</td><td>10</td><td>备份、灾难恢复、BCP 测试、RTO/RPO</td></tr>
        <tr><td><code>CRY</code></td><td>Cryptography &amp; Key Management</td><td>8</td><td>加密标准、密钥轮换、证书管理</td></tr>
        <tr><td><code>CMP</code></td><td>Compliance &amp; Assurance</td><td>9</td><td>法规合规、内部审计、外部审计准备</td></tr>
        <tr><td><code>AIG</code></td><td>AI Governance &amp; Trustworthiness</td><td>27</td><td>AI 政策与清单、AI 风险管理、公平性、透明度、第三方 AI</td></tr>
    </table>

    <h3>如何回答问题</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Assessment Questionnaire</span>。</li>
        <li>在列表中找到您的评估，然后点击 <span class="btn-label">Open</span>。</li>
        <li>您将看到 15 个安全领域以一排选项卡的形式列出（GOV、IAM、DSP 等）。点击某个选项卡可查看该领域的问题，或点击 <strong>All Domains</strong> 查看所有问题。</li>
        <li>对于每个问题，您需要提供两项信息：
            <ul>
                <li><span class="field-label">Maturity Rating</span>（默认 1-4；配置自定义成熟度模型后为 1-5，请参阅 <a href="#admin-risk-scoring">可配置成熟度模型</a>）&mdash; 您的组织对此控制措施的实施成熟度如何？
                    <ul>
                        <li><strong>1 &mdash; Initial/Ad Hoc：</strong>没有正式流程，执行不一致或完全未执行。</li>
                        <li><strong>2 &mdash; Developing：</strong>存在一些流程但未能持续遵循，部分有文档记录。</li>
                        <li><strong>3 &mdash; Defined：</strong>已建立正式的文档化流程并持续遵循。</li>
                        <li><strong>4 &mdash; Managed/Optimized：</strong>流程经过衡量、监控，并持续改进。</li>
                    </ul>
                </li>
                <li><span class="field-label">Conformity Status</span> &mdash; 该问题的合规状态：
                    <ul>
                        <li><strong>Conforming</strong> &mdash; 已完全实施，满足要求</li>
                        <li><strong>Partial</strong> &mdash; 部分实施，仍存在差距</li>
                        <li><strong>Non-Conforming</strong> &mdash; 未实施或不满足要求</li>
                        <li><strong>Not Applicable</strong> &mdash; 此问题不适用于您的组织</li>
                    </ul>
                </li>
            </ul>
        </li>
        <li>可选：添加<span class="field-label">备注</span>来解释您的答案。强烈建议这样做 &mdash; 审计员会希望看到您的理由说明。</li>
        <li>您的回复会在填写过程中<strong>自动保存</strong>，无需点击保存按钮。如果您更改了已验证的答案，它会恢复为 Pending 状态，以便重新核查。</li>
        <li>继续回答全部 15 个领域的问题。您无需在一次会话中完成所有内容 &mdash; 随时可以回来继续。</li>
    </ol>

    <div class="callout callout-info">
        <strong>提示 &mdash; 成熟度决定合规状态：</strong>设置成熟度评级后，系统可自动推导合规状态：成熟度 3-4 = Conforming，成熟度 2 = Partial，成熟度 1 = Non-Conforming。如有需要可手动覆盖。
    </div>

    <div class="callout callout-warning">
        <strong>重要提示：</strong>您回答的每个问题都会映射到多个框架的要求。例如，回答一个关于"多因素身份验证"（IAM 领域）的问题，会同时更新您在 SOC 2、ISO 27001、PCI DSS、NIST CSF 和 CMMC 的合规评分，永远不需要重复回答相同的概念。
    </div>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment-questions.png" alt="Answering questions in the assessment questionnaire" loading="lazy">
        <figcaption><strong>填写问卷。</strong>页眉实时跟踪<em>进度</em>、<em>CSF 成熟度</em>和<em>合规性</em>。领域选项卡（GOV、IAM、DSP、&hellip;）各显示该领域的当前评分；点击可跳转到其问题。对于每个问题，您需设置<strong>成熟度</strong>评级（默认 1&ndash;4，配置自定义量表后最多为 1&ndash;5）和<strong>合规</strong>状态 &mdash; 答案自动保存。使用 <span class="btn-label">Show Unanswered Questions</span> 查找剩余未回答的问题。</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step3">
    <h2>第 3 步：上传证据</h2>
    <p>证据证明您的答案准确无误。审计员希望看到每项合规声明的证据，证据可包括截图、配置导出文件、策略文档、审计日志、证书等。</p>

    <h3>如何在评估过程中上传证据</h3>
    <ol class="steps">
        <li>在 <span class="menu-label">Assessment Questionnaire</span> 中回答问题时，点击该问题上的 <span class="btn-label">Notes</span>。打开的面板中有<strong>证据附件</strong>部分。</li>
        <li>从您的计算机中选择文件。支持的类型包括 PDF、图片（PNG、JPG）、Word 文档、Excel 表格和文本文件。</li>
        <li>点击 <span class="btn-label">Upload</span>。</li>
        <li>文件名将成为证据标题，因此请在上传前为文件取一个清晰的名称（例如"MFA Configuration Screenshot - Okta Admin Console.png"）。</li>
        <li>证据自动关联到当前评估问题。</li>
        <li>每个问题可上传多个证据文件。</li>
    </ol>

    <div class="callout callout-success">
        <strong>安全性：</strong>所有上传的证据文件在存储到数据库之前均经过加密（AES-256-CBC）。下载证据时，文件会即时解密。这确保了敏感合规文件在静态存储时受到保护。
    </div>

    <h3>证据库</h3>
    <p>您也可以通过 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span> 单独管理证据。此页面显示所有评估和控制措施的全部证据，可按类型、状态和到期日期筛选。</p>
</div>


<div class="doc-section" id="grc-step4">
    <h2>第 4 步：查看合规评分</h2>
    <p>随着您回答问题，平台会实时计算每个框架的合规百分比。</p>

    <h3>在框架页面查看评分</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>。</li>
        <li>在页面顶部，您将看到 <span class="field-label">Assessment</span> 下拉菜单。选择您要查看评分的评估，默认选择最近的评估。</li>
        <li>下拉菜单下方将显示框架卡片 &mdash; 每个已映射问题的合规框架对应一张卡片。每张卡片显示：
            <ul>
                <li>显示<strong>问题就绪度</strong>的<strong>环形图</strong>（例如 75%），其下方列出计算所依据的计数</li>
                <li><strong>框架代码和名称</strong>（例如"SOC2 &mdash; SOC 2 Type II"）</li>
                <li><strong>平均成熟度</strong>评分（如存在成熟度数据，显示为例如"3.50 / 4.00"）</li>
                <li>指标计数：<strong>Conforming</strong>、<strong>Partial</strong>、<strong>Non-Conforming</strong> 和 <strong>已映射问题</strong></li>
            </ul>
        </li>
        <li>点击任意框架卡片可打开该框架的详细<strong>合规报告</strong>。</li>
    </ol>

    <h3>合规百分比计算方法</h3>
    <p>合规百分比的计算公式为：</p>
    <div class="example-box">
        <strong>公式：</strong><code>（Conforming + Partial &times; 0.5）&divide; 适用的已映射答案数 &times; 100</code><br><br>
        &bull; <strong>Conforming</strong> 答案计为 100% 完成<br>
        &bull; <strong>Partial</strong> 答案计为 50% 完成<br>
        &bull; <strong>Not Applicable</strong> 答案从计算中排除<br>
        &bull; <strong>Non-Conforming</strong> 和 <strong>Not Assessed</strong> 答案计为 0%
    </div><p>框架卡片统计映射到该框架的每个问题答案。合规报告则按每项要求评分，因此其百分比可能与卡片不同。</p>

    <h3>当前支持的框架</h3>
    <table class="doc-table">
        <tr><th>框架</th><th>版本</th><th>映射问题数</th></tr>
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
    <h2>第 5 步：生成框架合规报告</h2>
    <p>回答问题后，您可以为任意框架生成详细的合规报告，该报告适合与审计员、监管机构或管理层分享。</p>

    <h3>如何生成报告</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>。</li>
        <li>从顶部的 <span class="field-label">Assessment</span> 下拉菜单中选择您的评估。</li>
        <li>点击您要生成报告的框架卡片（例如"SOC2 &mdash; SOC 2 Type II"）。</li>
        <li><strong>框架合规报告</strong>页面打开后显示：
            <ul>
                <li><strong>报告标题</strong> &mdash; 框架名称、评估标题、类型、状态、范围、主审计员、日期及<strong>要求覆盖率</strong>，并附计算所依据的计数以及没有已映射问题的要求数量</li>
                <li><strong>汇总统计</strong> &mdash; 可点击的卡片，显示总要求数、Conforming、Partial、Non-Conforming、Not Assessed 和 N/A 计数</li>
                <li><strong>要求卡片</strong> &mdash; 每个框架要求对应一张卡片，显示要求参考编号、标题、状态标签，以及所有映射问题及其回复</li>
            </ul>
        </li>
        <li>要<strong>按状态筛选要求</strong>，点击顶部任意汇总统计卡片。例如，点击 <strong>Non-Conforming</strong> 仅显示不合规要求。再次点击（或点击"Total Requirements"）可显示全部。</li>
        <li>要<strong>打印报告</strong>，点击顶部的 <span class="btn-label">Print Report</span> 按钮，浏览器打印对话框将打开。您可以打印为纸质文件，或选择"另存为 PDF"创建 PDF 文件。</li>
    </ol>

    <h3>每张要求卡片显示的内容</h3>
    <p>报告中每项要求将显示：</p>
    <ul>
        <li><strong>要求参考编号</strong> &mdash; 官方参考编号（例如 SOC 2 的"CC6.1"）</li>
        <li><strong>要求标题</strong> &mdash; 要求的具体内容</li>
        <li><strong>状态标签</strong> &mdash; 颜色标识：绿色（Conforming）、琥珀色（Partial）、红色（Non-Conforming）、灰色（Not Assessed / N/A）</li>
        <li><strong>映射问题</strong> &mdash; 映射到此要求的每个问题，显示：
            <ul>
                <li>问题参考编号和文本</li>
                <li>成熟度评级（1-4），附带可视化进度条</li>
                <li>合规状态</li>
                <li>验证状态（Pending、Validated、Rejected、Needs Review）</li>
                <li>评估员姓名和日期</li>
                <li>映射强度（Exact、Strong、Partial、Related）</li>
                <li>评估员备注</li>
                <li>验证备注</li>
                <li>证据附件（附下载链接）</li>
            </ul>
        </li>
    </ul>
</div>


<div class="doc-section" id="grc-fairscore">
    <h2>CSF 成熟度评分仪表盘</h2>
    <p><strong>CSF Maturity Score</strong> 页面提供了一个可视化仪表盘，显示您的组织在所有 15 个安全领域的成熟度，与 NIST Cybersecurity Framework 对齐。</p>

    <h3>如何访问</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">CSF Maturity Score</span>。</li>
        <li>如果您有多个评估，请从下拉菜单中选择所需的评估。</li>
        <li>页面显示：
            <ul>
                <li><strong>总体 FAIR 评分</strong> &mdash; 所有领域的加权平均成熟度评分</li>
                <li><strong>雷达图</strong> &mdash; 以蜘蛛/雷达图形式展示所有 15 个领域的评分</li>
                <li><strong>领域评分卡片</strong> &mdash; 每个领域的独立卡片，显示平均成熟度、已回答问题数及合规状态分布</li>
                <li><strong>框架问题就绪度</strong> &mdash; 水平进度条，显示每个框架有多少已映射问题已满足</li>
                <li><strong>风险热力图</strong> &mdash; 按可能性和影响显示活跃风险，并附完整风险登记册的链接</li><li><strong>差距分析 - 主要发现项</strong> &mdash; 列出回答为 Partial 或 Non-Conforming 的问题及其各自影响的框架要求的表格</li>
            </ul>
        </li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grc-fairscore.png" alt="CSF Maturity Score dashboard with radar chart" loading="lazy">
        <figcaption><strong>GRC Module &rarr; CSF Maturity Score。</strong>四个标题数据块——<em>CSF Maturity Score</em>（量表反映已配置的成熟度模型；默认为 1&ndash;4）、<em>Compliance Rate</em>、<em>Questions Answered</em> 和 <em>Gaps Found</em>——一目了然地总结您的安全态势。<strong>安全领域成熟度雷达图</strong>展示所有 15 个领域，右侧列表给出每个领域的精确平均分。可从顶部下拉菜单选择所需评估。</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-gaps">
    <h2>差距分析</h2>
    <p><strong>差距分析</strong>页面汇总了评估过程中发现的每一个弱项——每个被标记为 <strong>Non-Conforming</strong> 或 <strong>Partial</strong> 的问题——形成一份按优先级排序的工作清单，回答"我们在哪些方面存在不足，每个不足影响哪些内容？"</p>

    <h3>如何访问</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Gaps</span>。</li>
        <li>从 <span class="field-label">Assessment</span> 下拉菜单中选择要分析的评估。</li>
    </ol>

    <h3>页面显示内容</h3>
    <p>顶部四个汇总数据块分别统计您的<strong>总差距数</strong>、<strong>Non-Conforming</strong>、<strong>Partial</strong> 和<strong>已关联风险</strong>的差距数。下方每个差距以行的形式列出，包含：</p>
    <ul>
        <li><strong>严重程度</strong> &mdash; 标签：<em>Non-Conforming</em>（红色）或 <em>Partial</em>（琥珀色）。</li>
        <li><strong>领域</strong>和<strong>参考编号</strong> &mdash; 安全领域和具体问题参考编号（例如 <code>GOV-08</code>）。</li>
        <li><strong>发现</strong> &mdash; 描述缺失内容的问题文本。</li>
        <li><strong>框架影响</strong> &mdash; 此差距影响的所有框架要求的标签，让您一眼看出修复单个问题是否同时改善 SOC 2、ISO 27001、PCI DSS 等多个框架的合规性。</li>
        <li><strong>风险</strong> &mdash; 是否已为此差距记录风险，以及打开完整详情的 <span class="btn-label">View</span> 操作。</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/grc-gaps.png" alt="Gap Analysis page listing non-conforming and partial findings" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Gaps。</strong>每个不合规或部分合规的回复都成为一个差距。<strong>框架影响</strong>列显示该差距触及每个框架中的哪些要求——关闭一个差距可同时提升多个框架的合规性。</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-frameworks">
    <h2>框架页面</h2>
    <p><strong>Frameworks</strong> 页面是查看所有受支持框架合规状态的中心枢纽，显示基于评估的合规数据。</p>

    <h3>如何使用</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span>。</li>
        <li>从 <span class="field-label">Assessment</span> 下拉菜单中选择一个评估，页面默认显示最近的评估。</li>
        <li>页面以网格形式展示框架卡片，仅显示已映射问题的框架。每张卡片显示<strong>问题就绪度</strong>（已满足的已映射问题所占百分比）、成熟度评分和指标计数。</li>
        <li>点击框架卡片可打开详细的合规报告。</li>
    </ol>

    <figure class="doc-figure">
        <img src="app/docs/grc-frameworks.png" alt="Compliance Frameworks page with per-framework compliance cards" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Frameworks。</strong>顶部数据块统计您的框架数、平均准备度、总要求数以及<em>需要关注</em>的数量。每张卡片显示框架的合规环形图、平均成熟度，以及 Conforming / Partial / Non-Conforming / 已映射问题 分布。点击任意卡片可打开该框架的完整合规报告。卡片上的百分比是问题就绪度，即已满足的映射问题所占比例。报告按要求计算，因此两个数字不同。</figcaption>
    </figure>

    <h3>框架要求树</h3>
    <p>每个框架还有一个要求列表。要打开它，请打开框架的合规报告并点击 <span class="btn-label">Back to Framework</span>。（如果您还没有任何评估，点击框架卡片也会打开此列表。）该列表显示框架中的每项要求及其参考编号、标题、描述和映射到它的控制措施。管理员和 Cyber GRC 用户可在此添加和编辑要求。</p>
</div>


<div class="doc-section" id="grc-controls">
    <h2>内部控制措施</h2>
    <p><strong>内部控制措施</strong>是您的组织已实施的具体安全措施。示例："所有系统启用多因素身份验证"、"每日加密备份"、"年度渗透测试"。</p>

    <h3>如何创建控制措施</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Internal Controls</span>。</li>
        <li>点击 <span class="btn-label">+ New Control</span>。</li>
        <li>填写以下字段：
            <ul>
                <li><span class="field-label">标题</span>：简短名称（例如“所有用户账户启用 MFA”）</li>
                <li><span class="field-label">描述</span>：该控制措施的作用</li>
                <li><span class="field-label">类型</span>：预防性、检测性、纠正性或指令性</li>
                <li><span class="field-label">类别</span>：技术、管理或物理</li>
                <li><span class="field-label">状态</span>：已计划、进行中、已实施或不适用</li>
                <li><span class="field-label">负责人</span>：负责的人员（管理员和 Cyber GRC 成员）</li>
                <li><span class="field-label">频率</span>：该控制措施的运行频率（持续、每天、每周、每月、每季度、每年或临时）</li>
                <li><span class="field-label">风险等级</span>：低、中、高或关键</li>
            </ul>
        </li>
        <li>点击 <span class="btn-label">创建控制措施</span>。</li>
        <li>打开该控制措施，使用 <span class="btn-label">添加映射</span> 将其关联到它所满足的框架要求，覆盖程度可为完全或部分。一项控制措施可以覆盖多个框架中的要求。</li>
    </ol>

    <div class="callout callout-success">
        <strong>核心优势 &mdash; 跨框架映射：</strong>单个控制措施（如"MFA"）可同时满足 SOC 2（CC6.1）、ISO 27001（A.8.5）、PCI DSS（8.4.2）和 NIST CSF（PR.AC-7）的要求。映射一次即可覆盖所有框架。
    </div>
</div>


<div class="doc-section" id="grc-crosswalk">
    <h2>框架交叉对照</h2>
    <p><strong>框架交叉对照</strong>显示符合某一框架的要求如何自动为另一框架提供覆盖。例如，如果您已符合 SOC 2，那么您已覆盖 ISO 27001 的多少内容？</p>

    <h3>如何使用</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Framework Crosswalk</span>。</li>
        <li>选择 <span class="field-label">Source Framework</span>（您已完成的框架，例如"SOC 2"）。</li>
        <li>选择 <span class="field-label">Target Framework</span>（您要对比的框架，例如"ISO 27001"）。</li>
        <li>点击 <span class="btn-label">生成对照</span>。页面会显示哪些目标要求已由您的源控制措施覆盖，哪些存在差距。</li>
    </ol>
</div>


<div class="doc-section" id="grc-evidence">
    <h2>证据库</h2>
    <p><strong>证据库</strong>是组织所有合规证据的集中存储库。</p>

    <h3>如何上传证据</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span>。</li>
        <li>点击 <span class="btn-label">+ Upload Evidence</span>。</li>
        <li>填写 <span class="field-label">标题</span>、<span class="field-label">证据类型</span>（屏幕截图、文档、证书、配置、报告等）、<span class="field-label">描述</span>，如果证据会过期，还要填写 <span class="field-label">有效期至（可选）</span>。</li>
        <li>选择要上传的文件，或输入证据存放位置的链接。</li>
        <li>点击 <span class="btn-label">上传证据</span>。文件会被加密并安全存储。</li>
        <li>然后您可以将此证据关联到特定的控制措施或评估答复。</li>
    </ol>

    <h3>证据状态</h3>
    <table class="doc-table">
        <tr><th>状态</th><th>含义</th></tr>
        <tr><td><strong>Current</strong></td><td>有效的当前证据</td></tr>
        <tr><td><strong>Expired</strong></td><td>已超过有效期 &mdash; 需要更新</td></tr>
        <tr><td><strong>Superseded</strong></td><td>已被更新证据替代</td></tr>
        <tr><td><strong>即将到期</strong></td><td>有效，但将在 30 天内到期</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-policies">
    <h2>策略管理</h2>
    <p><strong>Policies</strong>（策略）页面提供完整的策略生命周期管理——从草稿、审批、发布到定期审查。</p>

    <h3>如何创建策略</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Policy Management</span> &rarr; <span class="menu-label">Policies</span>。</li>
        <li>点击 <span class="btn-label">+ New Policy</span>。</li>
        <li>填写标题、类别（安全、隐私、合规、访问控制、事件响应、业务连续性、人力资源、IT、运营或其他）以及两次审查之间最多可间隔的月数。</li>
        <li>编写政策内容。支持 Markdown 格式。页面会显示排版后的内容。审查在 30 天内到期或已逾期时，负责人会收到邮件，每周最多一次。</li>
        <li>点击 <span class="btn-label">创建政策</span>。政策以 <span class="status-label">草稿</span> 状态开始。</li>
        <li>准备就绪后，依次将其推进到<strong>审查</strong> &rarr; <strong>已批准</strong> &rarr; <strong>已发布</strong>。之后读者即可确认已阅。</li>
    </ol>

    <h3>策略生命周期</h3>
    <p><span class="status-label">Draft</span> &rarr; <span class="status-label">Review</span> &rarr; <span class="status-label">Approved</span> &rarr; <span class="status-label">Published</span> &rarr;（定期审查或 <span class="status-label">Retired</span>）</p><p>策略的详细信息（标题、类别、负责人、审查频率）可以在不创建新版本的情况下更改。更改频率会调整下次审查日期。</p>
</div>


<div class="doc-section" id="grc-audits">
    <h2>审计与发现</h2>
    <p><strong>Audits</strong>（审计）页面管理完整的审计生命周期——从规划、现场工作、发现、整改到关闭。</p>

    <h3>如何创建审计</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Audits</span>。</li>
        <li>点击 <span class="btn-label">+ New Audit</span>。</li>
        <li>填写标题、类型（内部、外部、认证、监督、就绪评估）、<span class="field-label">框架</span>、<span class="field-label">首席审计员</span>、<span class="field-label">计划开始</span> 和 <span class="field-label">计划结束</span>。</li>
        <li>点击 <span class="btn-label">创建审计</span>。审计报告打开时为模板文本；配置 AI 平台后，<span class="btn-label">使用 AI 起草</span> 可生成草稿。</li>
    </ol>

    <h3>记录发现项</h3>
    <p>发现项保存在其所属的审计中；没有单独的发现项页面。</p>
    <ol class="steps">
        <li>打开一项审计，点击 <span class="btn-label">添加发现项</span>。</li>
        <li>填写 <span class="field-label">发现项标题</span>、<span class="field-label">严重程度</span>（信息、低、中、高、关键）、<span class="field-label">发现项类型</span>（不符合项、观察项、改进机会、优势）和 <span class="field-label">描述</span>。</li>
        <li>将该发现项关联到相关的要求或控制措施。</li>
        <li>在<strong>整改计划</strong>下，将修复工作分配给某人并设定目标日期。</li>
        <li>跟踪该发现项，直到其状态为<strong>已验证关闭</strong>，或将其记录为<strong>已接受风险</strong>。</li>
    </ol>

    <h3>审计状态</h3>
    <table class="doc-table">
        <tr><th>状态</th><th>含义</th></tr>
        <tr><td><strong>Planning</strong></td><td>定义范围、目标和计划</td></tr>
        <tr><td><strong>Fieldwork</strong></td><td>主动测试、证据审查和访谈</td></tr>
        <tr><td><strong>Reporting</strong></td><td>起草审计报告和记录发现</td></tr>
        <tr><td><strong>Remediation</strong></td><td>发现已报告；团队正在修复问题</td></tr>
        <tr><td><strong>Closed</strong></td><td>所有发现已解决，审计完成</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-risks">
    <h2>风险登记册</h2>
    <p><strong>风险登记册</strong>跟踪组织风险，包含可能性/影响评分、处置计划以及与控制措施的关联。</p>

    <h3>如何添加风险</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Risk Register</span>。</li>
        <li>点击 <span class="btn-label">+ New Risk</span>。</li>
        <li>填写 <span class="field-label">风险标题</span>、<span class="field-label">描述</span> 和 <span class="field-label">类别</span>（战略、运营、财务、合规、声誉、技术、第三方）。</li>
        <li>设置 <span class="field-label">可能性</span>（罕见、不太可能、可能、很可能、几乎肯定）和 <span class="field-label">影响</span>（可忽略、轻微、中等、重大、灾难性）。</li>
        <li>系统计算<strong>固有风险评分</strong>（可能性 &times; 影响，范围为 1-25）。</li>
        <li>选择 <span class="field-label">处置措施</span>：接受、缓解、转移或规避。</li>
        <li>关联缓解该风险的内部控制措施，并输入仍然存在的<strong>剩余风险评分</strong>。如果留空，则与固有评分相同。</li>
    </ol>
</div>


<div class="doc-section" id="grc-monitors">
    <h2>持续监控</h2>
    <p><strong>持续监控</strong>是按计划（每小时、每天、每周或每月）自动验证安全控制措施的自动化检查。</p>

    <h3>如何创建监控</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Continuous Monitors</span>。</li>
        <li>点击 <span class="btn-label">+ New Monitor</span>。</li>
        <li>填写监控器名称、采集器（检查内容）、运行频率（每小时、每天、每周、每月），以及 JSON 格式的采集器设置。还要选择其读取数据的集成：没有集成的监控器无法保存。</li>
        <li>将监控器关联到某项内部控制措施。</li>
        <li>保存。已启用的监控器会按计划自动运行；您可以随时停用它。</li>
        <li>在监控详情页面查看结果（Pass、Fail、Error、Warning）和执行历史。要立即运行检查，请在该页面点击 <span class="btn-label">Run Now</span> 并确认。</li>
    </ol>
</div>


<div class="doc-section" id="grc-tasks">
    <h2>任务收件箱</h2>
    <p><strong>任务收件箱</strong>显示所有评估中分配给您的全部 GRC 任务。任务在评估过程中创建，用于委派证据收集、整改、审查或文档编制等工作。管理员和 GRC 团队可以取消任务，之后再重新打开。</p>

    <h3>如何使用</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Task Inbox</span>。</li>
        <li>您将看到分配给您的任务列表。每个任务显示：标题、类型（Evidence Request、Remediation、Review、Documentation、Implementation）、优先级、截止日期和状态。</li>
        <li>按状态或优先级筛选列表，并通过每个任务上的 <span class="field-label">评估</span> 名称了解其所属位置。</li>
        <li>开始处理任务时点击 <span class="btn-label">开始处理</span>，完成后点击 <span class="btn-label">标记为完成</span>。</li>
    </ol>
</div>


<div class="doc-section" id="grc-dashboard">
    <h2>GRC 仪表盘</h2>
    <p><strong>GRC 仪表盘</strong>是您的合规指挥中心 &mdash; 单页面展示您整体 GRC 态势的概览。</p>

    <h3>仪表盘显示内容</h3>
    <ul>
        <li><strong>框架合规概览</strong>和<strong>框架就绪度</strong>：每个框架的合规百分比</li>
        <li><strong>控制措施实施状态</strong>：已实施和已计划的控制措施数量</li>
        <li><strong>当前证据</strong>和<strong>即将到期的证据（30天）</strong>：有效的证据，以及需要尽快更新的证据</li>
        <li><strong>未处理的发现项</strong>和<strong>逾期整改</strong>：仍待修复的审计发现项</li>
        <li><strong>待审查的策略</strong>：已到审查日期的政策</li>
        <li><strong>持续监控健康状况</strong>：持续监控器的通过和失败状态</li>
    </ul>

    <h3>如何访问</h3>
    <p>导航至 <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">GRC Dashboard</span>。</p>
</div>


<!-- ================================================================
     TPRM MODULE
     ================================================================ -->
<div class="doc-section" id="tprm-overview">
    <h2>TPRM 模块：什么是第三方风险管理？</h2>
    <p>每家公司都依赖外部供应商——云服务提供商、薪资公司、营销平台、IT 顾问。每个供应商都可能访问您的数据或系统。<strong>TPRM</strong> 帮助您回答："每个供应商的风险有多大，他们是否在保护我们的数据？"</p>
    <ul>
        <li>在一个地方添加和跟踪所有供应商</li>
        <li>分配风险等级（Tier 1 = 最高风险，Tier 3 = 最低风险）</li>
        <li>向供应商发送安全问卷（评估）</li>
        <li>使用外部安全评级服务自动为供应商评分</li>
        <li>执行定量风险分析（FAIR）以估算潜在财务损失</li>
        <li>跟踪第四方风险（您的供应商的供应商）</li>
        <li>发现未受管理的 SaaS 应用（Shadow SaaS）</li>
        <li>对照加州隐私法检查供应商，并管理其合同、签名和续约（<a href="#legal-overview">法务板块</a>）</li>
    </ul>
</div>

<div class="doc-section" id="tprm-add-vendor">
    <h2>添加新供应商</h2>
    <ol class="steps">
        <li>在左侧侧边栏中，展开 <span class="menu-label">TPRM Module</span>，然后展开 <span class="menu-label">Stakeholders</span> 部分。</li>
        <li>点击 <span class="menu-label">新建请求</span>。这会打开管理员构建的引入表单。如果有多个表单，请选择适用的那个。</li>
        <li>回答表单上标记为必填的问题。最重要的几项是：
            <ul>
                <li>公司的<strong>法定名称</strong></li>
                <li><strong>主域名</strong>，不含 https://（例如“acmecloud.com”）。安全评级使用它来查找该供应商</li>
                <li><strong>主要联系人</strong>：姓名、电子邮件和电话</li>
                <li><strong>供应商将处理的数据</strong>：PII、敏感 PII (SPII) 和 SOX 记录的数量</li>
                <li><strong>加州隐私 (CCPA)</strong> 问题（当 <a href="#legal-ccpa">CCPA 模块</a>启用时）</li>
            </ul>
        </li>
        <li>保存表单。供应商以 <span class="status-label">草稿</span> 状态开始。有关提交审查的方法，请参阅<a href="#onboarding-workflow">供应商引入</a>。</li>
    </ol>

    <div class="callout callout-info">
        <strong>供应商等级说明：</strong><br>
        &bull; <strong>第 1 层 - 关键</strong>：发生泄露可能造成实际财务损失，或服务中断可能严重扰乱业务。每月重新评分。<br>
        &bull; <strong>第 2 层 - 标准</strong>：可能造成一定的财务损失或处罚，但程度低得多。每 90 天重新评分。<br>
        &bull; <strong>第 3 层 - 低优先级</strong>：数据和财务风险很小或没有。每年重新评分一次。
    </div>
</div>

<div class="doc-section" id="tprm-lifecycle">
    <h2>供应商生命周期</h2>
    <p>供应商从一个请求开始，并依次经历以下状态：</p>
    <p><span class="status-label">草稿</span> &rarr; <span class="status-label">已提交</span> &rarr; <span class="status-label">审查中</span>、<span class="status-label">AI 审查</span> 或 <span class="status-label">评估</span> &rarr; <span class="status-label">已批准</span> 或 <span class="status-label">已拒绝</span></p>
    <p>每个状态的说明见<a href="#onboarding-workflow">供应商引入</a>。您停止使用的供应商会标记为 <span class="status-label">未激活</span>。已批准的供应商每 365 天需重新审查一次：打开 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">年度审查</span> &rarr; <span class="menu-label">供应商审查</span>，查看哪些审查已逾期或即将到期，并点击某个供应商上的 <span class="btn-label">完成审查</span> 进行审查。供应商文档选项卡中即将到期的证书会出现在网络安全待办事项中，Cyber TPRM 用户会在到期前 30 天和到期后各收到一封邮件。</p>
</div>

<div class="doc-section" id="assessment-respondent">
    <h2>评估受访者</h2>
    <p>每个供应商可以指定一位<strong>问卷受访者</strong>——一位接收安全评估的特定联系人，代替主要供应商联系人。</p>
    <h3>设置受访者</h3>
    <p>打开供应商的 <span class="menu-label">Custom Data</span> 标签页，滚动至 <span class="field-label">Questionnaire Respondent</span> 部分。输入姓名和电子邮件地址，然后勾选 <span class="field-label">Use as the default recipient for this vendor's assessments</span>，并保存。</p>
    <p>勾选该复选框后，所有未来发送给该供应商的评估都会发送至受访者的电子邮件。受访者可随时更改；正在进行中的现有评估不受影响。</p>
    <div class="callout callout-info">
        <strong>提示：</strong>当安全问卷应发送给特定技术联系人（例如 CISO 或 IT 经理）而非档案中的主要供应商电子邮件地址时，请使用此功能。
    </div>
</div>

<div class="doc-section" id="assessment-stakeholder-copy">
    <h2>将评估发送给利益相关者</h2>
    <p>创建或重新发送评估时，勾选 <span class="field-label">同时发送给相关负责人</span> 即可让该供应商的利益相关者知悉。每位备用相关负责人都列在 <span class="field-label">同时发送给备用相关负责人：</span> 下，各有自己的复选框。默认不勾选任何项。重新发送会再次通过电子邮件发送链接，并将其延长 30 天。已完成的评估无法重新发送。如需在供应商提交评估时向团队发送邮件，管理员可在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">邮件设置</span> &rarr; <strong>供应商</strong> 中开启，并选择 Cyber TPRM、指定地址或两者。默认关闭。</p>
    <p>在 <span class="field-label">致相关负责人</span> 下写一条备注，他们会收到邮件的单独副本，您的备注显示为顶部的横幅；供应商永远看不到它。该框预填了一条标准备注；清空后，他们只是被抄送 (CC)。问卷本身仍由供应商填写。</p>
</div>

<div class="doc-section" id="tprm-assessments">
    <h2>供应商评估</h2>
    <p>供应商评估是发送给供应商、用于评估其安全态势的安全问卷。<span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">供应商评估</span> &rarr; <span class="menu-label">所有评估</span> 列出全部评估；<span class="menu-label">待处理</span> 和 <span class="menu-label">进行中</span> 显示尚未完结的评估。</p>
    <ol class="steps">
        <li>打开一个供应商，转到<strong>评估</strong>选项卡，然后点击 <span class="btn-label">+ 新建评估</span>。您也可以从“供应商评估”页面开始。</li>
        <li>选择 <span class="field-label">评估类型</span> 以及链接的有效期，并核对将接收评估的供应商联系人。</li>
        <li>点击 <span class="btn-label">创建评估</span>。供应商会收到一封附有问卷链接的电子邮件。</li>
        <li>提交后，打开它查看答复。对于带有差距规则的评估（例如 CCPA 问卷），不满足要求的答复会列为差距。</li>
    </ol>
</div>

<div class="doc-section" id="assessment-forms">
    <h2>评估表单：下载、填写、导入与 AI 自动填充</h2>
    <p>并非每个供应商都愿意在浏览器中回答问卷。在单个评估的页面上（<span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Assessments</span> &rarr; 打开一个评估），您可以将离线副本交给供应商、取回填写完成的文件，或让 AI 提供商根据供应商自己的证书预填答案。这些按钮位于评估顶部附近的一行中。</p>

    <h3>将评估下载为可填写的文件</h3>
    <ul>
        <li><span class="btn-label">下载可填写表单 (PDF)</span> &mdash; 可填写的 PDF 表单。每个问题都成为真正的表单字段，因此供应商可以直接在文件中输入内容和勾选复选框。</li>
        <li><span class="btn-label">下载可填写表单 (Excel)</span> &mdash; 真正的 <code>.xlsx</code> 工作簿，可在 Excel、Google Sheets 或 LibreOffice 中填写。单选问题带有单元格内下拉列表，条件问题在不适用时会自动变灰。</li>
    </ul>
    <div class="callout callout-info">
        <strong>可填写的 PDF 现在可在任何浏览器中使用，而不仅限于 Adobe。</strong>复选框带有内置外观，因此可在 Chrome、Edge 及其他内置 PDF 查看器中显示和切换（此前它们只能在 Adobe Acrobat/Reader 中使用）。名为 <strong>&ldquo;SIGNATURE (TYPE FULL NAME)&rdquo;</strong> 的输入姓名字段让任何人都能在任何查看器中签名；仅 Adobe 支持的数字签名和签署日期字段保持隐藏，除非在能够实际使用它们的 Acrobat/Reader 中打开。
    </div>

    <h3>导入填写完成的评估（PDF、Excel 或 CSV）</h3>
    <p>当供应商将填写完成的文件发回时，点击 <span class="btn-label">Import Completed Assessment</span> 并上传。评估完成或所有问题都已回答后，该按钮不再显示。平台会自动检测格式——填写完成的 <strong>PDF</strong>、<strong>Excel (.xlsx)</strong> 或 <strong>CSV</strong>——并将答案合并到评估现有的回复中。</p>
    <div class="callout callout-warning">
        <strong>文件的参考编号必须匹配。</strong>每个下载的文件都带有一个隐藏的<strong>参考编号</strong>（评估的 ID）。如果参考编号缺失或属于其他评估，导入将被拒绝且不会写入任何内容——因此答案永远不会落到错误的评估上。
    </div>

    <h3>只有证书怎么办？</h3>
    <p>填写评估的供应商可能会获得一个捷径：如果他们持有相关认证，可以上传该认证以代替逐一回答问题。<strong>&ldquo;Do you have a Certificate?&rdquo;</strong> 提示现在会显示模板作者撰写的任何<strong>证书上传说明</strong>，因此不再局限于 ISO 27001——模板可以邀请 SOC 2 Type 2、ISO 27001 或任何其他证书。（模板作者在模板构建器中设置此文本；请参阅 <a href="#admin-templates">评估模板构建器</a>。）</p>

    <h3>根据认证进行 AI 自动填充</h3>
    <p>如果您的管理员已配置 <a href="#admin-ai">AI 提供商</a>，授权审查员可以让 AI 读取供应商上传的认证文档并预填问卷。在评估页面上点击 <span class="btn-label">&#9889; Auto-Fill from Certifications</span>。</p>
    <figure class="doc-figure">
        <img src="app/docs/assessment-ai-autofill.png" alt="The Auto-Fill from Certifications button on a vendor assessment" loading="lazy">
        <figcaption><strong>根据认证自动填充。</strong>在配置了 AI 提供商的情况下，该按钮会与 <strong>下载可填写表单 (PDF)</strong>、<strong>下载可填写表单 (Excel)</strong> 和 <strong>Import Completed Assessment</strong> 并排显示。它会读取供应商当前的认证文档，并填写这些文档所能回答的问题。</figcaption>
    </figure>
    <p>点击该按钮时，系统会提醒您：<em>&ldquo;This will analyze the vendor's certification documents and pre-fill unanswered questions. Existing answers will not be changed.&rdquo;</em> 随后 AI 会处理供应商的证书和报告，并显示结果，例如 <em>&ldquo;Filled 12 of the 30 questions that apply.&rdquo;</em> 需要了解以下几点：</p>
    <ul>
        <li><strong>仅使用当前有效的证书。</strong>它会读取供应商上传的、类型为<em>认证（Certification）</em>且<strong>处于活跃状态且未过期</strong>的文档（PDF、CSV、Excel 和 HTML 文档；最近的几份）。已过期或被替代的证书将被忽略。</li>
        <li><strong>CCPA 问卷还可以读取已发布的政策。</strong>在按钮旁输入 <em>CCPA 政策 URL</em>，或附加从浏览器保存为 HTML 的页面、PDF 或 CSV 文件。每个文件都会先进行病毒检查。Cyber TPRM 和法务都可以执行此操作；由法务运行自动填写时，只读取该页面和附加的文件，不读取供应商的证书。如果网站拒绝此服务器的访问，且您的 AI 提供商是 Anthropic，则会改用该提供商自己的网页读取工具。政策仅有所暗示的答案会列出来供您核对。</li>
        <li><strong>它只填写空白项。</strong>您已回答的问题不会被触碰，它绝不会覆盖已有答案。</li>
        <li><strong>它只根据文档实际内容作答。</strong>AI 被要求不得猜测；任何无法从文档中有把握地得出支持的内容都会留空，由人员来完成。</li>
        <li><strong>您始终掌握主动权。</strong>填写的答案会被保存，页面重新加载后显示这些答案，因此您可以在评估提交前审查并更改任何答案。</li>
    </ul>
    <div class="callout callout-info">
        <strong>谁可以使用，以及何时显示。</strong>当启用了 AI 提供商，且供应商存档中至少有一份当前有效的认证文档时，该按钮向<strong>管理员</strong>和 <strong>Cyber TPRM</strong> 用户显示。对于要求填写供应商政策页面地址的问卷（例如 CCPA 问卷），AI 还可以读取该页面，因此无需证书，<strong>法务</strong>用户也会看到该按钮。在已完成的评估中该按钮会被隐藏。
    </div>
</div>

<div class="doc-section" id="tprm-action-plan">
    <h2>供应商行动计划</h2>
    <p>供应商页面上的<strong>行动计划（Action Plan）</strong>标签页让网络安全团队针对该供应商安排后续工作——联系供应商、发送另一份评估、强制年度审查——并附带截止日期、负责人和一组持续的状态备注。每天运行的任务会在每项行动到期时将其触发，并转化为可跟踪的待办事项。</p>
    <p>从 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">利益相关者</span> &rarr; <span class="menu-label">供应商引入</span> 打开一个供应商，然后点击<strong>行动计划</strong>选项卡。该选项卡可供<strong>管理员</strong>和<strong>网络 TPRM</strong> 用户使用。</p>

    <h3>安排行动</h3>
    <ol class="steps">
        <li>在<strong>行动计划</strong>标签页上，点击 <span class="btn-label">+ Create Action</span>。</li>
        <li>选择 <span class="field-label">Action</span>：<strong>Contact Vendor</strong>、<strong>Contact Stakeholder</strong>、<strong>Send Assessment</strong> 或 <strong>Force Annual Review</strong>。（如果您选择 <strong>Send Assessment</strong>，会出现 <span class="field-label">Vendor Assessment</span> 选择器，供您选择要发送的模板。）</li>
        <li>设置 <span class="field-label">Due Date</span> &mdash; 行动应触发的日期。</li>
        <li>在 <span class="field-label">Assign to (Cyber TPRM)</span> 下，勾选一个或多个 Cyber TPRM 负责人。（如果没有，行动将回退给供应商的利益相关者。）</li>
        <li>可选地勾选 <span class="field-label">Email assigned individuals when this action fires</span>，并使用 <span class="field-label">Notification email addresses</span> 改为发送到特定地址——用逗号分隔。留空则使用受托人自己的账户邮箱。</li>
        <li>撰写 <span class="field-label">Description</span>（它会被带入所创建的待办事项中），然后点击 <span class="btn-label">Create Action</span>。</li>
    </ol>

    <h3>行动触发时会发生什么</h3>
    <p>每项行动只在其截止日期当天或之后触发一次。触发会创建一个关联的<strong>网络安全待办事项（Cyber To-Do）</strong>，该待办事项会深度链接回此行动计划标签页，执行相应行动（对于 <strong>Send Assessment</strong>，它会将问卷通过电子邮件发送给供应商；对于 <strong>Force Annual Review</strong>，它会将年度审查标记为到期），并且——如果您启用了此选项——会向负责人或您列出的地址发送电子邮件。</p>

    <h3>行动状态</h3>
    <p>行动会经历以下状态：</p>
    <p><span class="status-label">Pending</span> &rarr; <span class="status-label">In Progress</span>（触发时自动设置）&rarr; <span class="status-label">Completed</span>，或者在触发时出现问题时变为 <span class="status-label">Problem</span>，或者在触发前被您取消时变为 <span class="status-label">Cancelled</span>。您可以随时自行更改状态；每日任务绝不会覆盖您已设置的状态。</p>

    <h3>状态备注</h3>
    <p>打开一项行动，可随工作进展添加带日期的<strong>状态备注</strong>。输入备注并点击 <span class="btn-label">Add Note</span>。您可以编辑或删除自己的备注；管理员可以编辑或删除任何人的备注。每次创建、编辑和删除都会被审计记录。</p>

    <div class="callout callout-info">
        <strong>&ldquo;Vendor Remediation Schedule&rdquo; 任务。</strong>触发到期行动的每日任务名为 <strong>Vendor Remediation Schedule</strong>，默认每天<strong>上午 7:00</strong> 运行。管理员可在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span> 页面启用、禁用或调整其时间。如果它此前处于关闭状态，会在下次运行时补齐，触发在此期间到期的所有行动。
    </div>
</div>

<div class="doc-section" id="alternate-stakeholders">
    <h2>备用利益相关者</h2>
    <p><strong>备用相关负责人</strong>在供应商的利益相关者无法处理时（例如休假期间）代为负责。</p>

    <h3>备用负责人可以做什么</h3>
    <p>对于与其关联的供应商，备用负责人可以做利益相关者能做的事：查看和编辑供应商、处理评估、备注和案例，以及完成年度审查。他们会收到相同的提醒。备用负责人<strong>不能</strong>：</p>
    <ul>
        <li>将供应商重新分配给另一位利益相关者</li>
        <li>在年度审查中移交供应商</li>
        <li>添加或移除备用负责人</li>
        <li>打开供应商文档选项卡中的文件</li>
    </ul>

    <h3>指派备用负责人</h3>
    <ol class="steps">
        <li>打开供应商页面，点击 <span class="btn-label">备用负责人</span>。</li>
        <li>在<strong>备用相关负责人</strong>窗口中，按姓名或电子邮件搜索用户。</li>
        <li>点击 <span class="btn-label">添加备用负责人</span>。一个供应商可以有多位备用负责人，可在同一窗口中移除他们。</li>
    </ol>

    <h3>发给备用负责人的评估副本</h3>
    <p>备用负责人可以收到评估邮件的副本，每人一个复选框。请参阅<a href="#assessment-stakeholder-copy">向利益相关者发送评估</a>。</p>
</div>

<div class="doc-section" id="tprm-srs">
    <h2>SRS 评分（安全评级）</h2>
    <p>SRS 评分根据 DNS 配置、SSL/TLS、电子邮件安全（SPF、DKIM、DMARC）、开放端口及其他技术指标，为每个供应商给出自动化的外部安全评分。转到 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">模块</span> &rarr; <span class="menu-label">SRS 评分</span> 可查看每个供应商的评分、搜索 CVE 或重新为供应商评分。</p><p>关闭 UpGuard 等评级来源后，供应商下次评分时会移除该来源留下的分数。历史分数会保留，供合规报告使用。</p><p><strong>检查了多少。</strong>外部扫描会显示其检查中有多大比例可以完成。按照 <span class="menu-label">Admin</span> 中设置的权重，至少完成 80% 才会给出评级。低于该比例时，供应商显示<em>证据不足</em>：没有评级、没有绿灯，也不会计入综合评分或 FAIR 分析。当某个域名仅在邮件方面有响应时会出现这种情况。只要存在未处理的严重漏洞，指示灯就不会是绿色；请核实该漏洞，如不适用可予以豁免。当供应商有多个域名时，主域名必须达到 80%；卡片会列出每个域名的比例。管理员可在评分页面将其他域名标记为业务关键：在该域名得到足够检查之前，指示灯不会变绿。电子邮件检查仅对接收邮件的域名（有 MX 记录）计分：缺少 SPF 或 DMARC 记录会降低评分。对其他域名，电子邮件部分不适用，不计入评分。</p>
    <p>管理员在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">SRS</span> 中选择评分来源。同一时间只有一个评级来源处于启用状态：<strong>UpGuard</strong>（默认）、<strong>Bitsight</strong>、<strong>SecurityScorecard</strong> 或 <strong>Black Kite</strong>，每个来源都有自己的选项卡，并使用您在该公司的账户。<strong>Shodan</strong> 可与之并用。供应商按其层级对应的周期重新评分。每个来源都有自己的评分尺度：切换到其他来源时，当前评分会被移除，并由新来源重新为每个供应商评分；带日期的历史记录会保留旧评分。</p>
</div>

<div class="doc-section" id="tprm-fair">
    <h2>FAIR 分析</h2>
    <p><strong>FAIR</strong>（Factor Analysis of Information Risk，信息风险因素分析）是一种定量风险模型，用于估算供应商安全事件可能造成的财务损失。</p>
    <p>导航至 <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">FAIR Analysis</span> 创建和查看分析。</p><p>仪表板显示活跃（已批准）供应商的预期年度损失，并单独一行显示评估中供应商的预期年度损失、各组在风险级别中的分布，以及每个供应商的最新分析。只有明确说明控制措施已实施或缺失的备注才会计入；结果页面会列出已计入的备注。业务影响留空时，中断按 $0 计算。不持有记录、不共享数据且影响低于 $10,000 的供应商，年度损失上限为 $1,000。如果供应商持有记录但旧结果被限制为 $1,000，页面会作出提示：请打开并重新提交。该数值是点估计，不是模拟结果。供应商的保额上限仅供比较，不影响损失；建议保额为一次重大事件的成本或年度损失的 3 倍，取较大者，并向上取整到常见的保单限额。合同可以要求其他金额。如果仪表板列出需要重新提交的分析，说明其数值按旧规则保存。提交时需要填写全部三项记录数量；仅当供应商不持有记录时才填 0。ISO 27001 证书仅在到期日之前降低数值；没有日期的证书在添加日期之前不计入。答案来自该供应商所有已完成的问卷，以最新的为先。每次保存都会保留：结果页面会列出各版本及其数值。管理员启用<strong>辅助分析</strong>后，AI 可以解释计算出的数值并列出需要核实的事项。它绝不设定或更改任何数值。管理员、Cyber TPRM 和法务可查看全公司总额以及所有人对已登记供应商的分析；其他人只能查看自己的。只有作者可以编辑分析。如需使用与供应商评分不同的评级，请填写原因；它会与您的姓名一起保存，并显示在结果页面上。</p><p>表单会询问您的数据是否与供应商共享。对于不持有您数据的供应商，每年 1,000 美元的上限仅在明确回答“否”后适用。外部评级只计算一次，作为安全评分的一部分。</p><p>计算遇到不明确的内容时会询问，而不是猜测。如果没有任何记录，也没有填写 <span class="field-label">Business Impact</span>，系统会要求填写（0 是有效答案）。对于数据共享问题，只有明确的<em>否</em>才算否。如果备注既提到某项控制又提到其例外（"MFA enforced; no MFA for payroll"），该控制不会降低任何数字，结果页面会显示两部分内容，供您确认。ISO 27001 证书从第一天到最后一天有效，除非其文档注明不涵盖您使用的服务。结果页面还会显示应用贵组织自身规则（例如供应商层级规则）之前的年度损失，已保存版本列表会显示每次保存使数字变化了多少。</p><p><strong>确认证书。</strong>只有在 Cyber TPRM 或管理员打开 ISO 27001 证书并在供应商的“文档”选项卡上确认之后，该证书才会降低数值。如果之后其日期或文件发生变化，必须重新确认。它说明证书存在，而不说明各项控制的实际效果。安全评分留空时，采用供应商自身评分的等级；如果供应商没有评分，系统会要求填写。针对过去日期运行的损失情景使用当时的答案，或说明这些答案已无从得知。已停用来源的评级目前不计入。Cyber TPRM 和管理员也可以自行在表单上勾选该框；对其他人而言，只有证书已确认时才计入。</p>
    <p><strong>损失情景</strong> 是在上述分析之外查看风险的另一种方式，不会改变上述分析的数字。在管理员于 <span class="menu-label">管理</span> &rarr; <span class="menu-label">FAIR 默认值</span> 中启用之前，它处于关闭状态。启用后，管理员、Cyber TPRM 和法务可在 <span class="menu-label">模块</span> 下找到 <span class="menu-label">损失情景</span>。</p><p>一个情景说明一项服务、一件可能发生的事、发生的频率以及每次事件的费用。系统没有内置频率：由您录入并说明来源。页面会计算许多模拟年份，并显示平均值、发生任何损失的概率以及糟糕年份的损失。每次更改都是新版本。管理员和 Cyber TPRM 填写理由后批准版本；在此之前它标为测试。</p><p>如果频率取决于供应商控制的好坏，证据页面会列出问卷、证书、评级和您自己的检查所显示的内容、哪些计入，以及其余为何不计入。互相矛盾的发现在有人作出决定之前不会作为有利证据计入。</p><p>选择多个情景即可合并查看：影响多家供应商的中断此时只计一次。您自己的保险和合同可以从结果中扣除。供应商的保险从不计入，因为它赔付给供应商。</p>
    <p><strong>草稿</strong>不显示在 FAIR 仪表板上；请在报告中使用草稿筛选查找。从未完成的草稿在 5 天没有更改后会被删除（<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span>，FAIR Draft Cleanup）。以前完成过的分析会保留。</p>
    <p><strong>每个供应商一个分析。</strong>为已有分析的供应商新建分析时会打开现有分析，导入或已完成的问卷会更新它。其作者、管理员和 Cyber TPRM 可以更改它；Legal 只能更改自己的分析。每个已提交的结果都保留在结果页面的历史记录中，并显示保存者。更改的草稿不会影响已完成的结果：在提交草稿之前，该结果继续有效。仍有多个分析的供应商会在 FAIR 仪表板上向管理员列出；管理员选择要保留的分析，其他分析并入其历史记录。</p>
</div>

<div class="doc-section" id="tprm-fourth-party">
    <h2>第四方风险</h2>
    <p>跟踪<em>您的供应商</em>所依赖的供应商。如果您的云服务提供商使用分包商进行数据存储，这就是第四方风险。您可以从侧边栏打开 <span class="menu-label">4th Party Risk</span>（技术集中度）、<span class="menu-label">CVE Search</span> 和 <span class="menu-label">Subprocessors</span>。此功能对管理员和 Cyber TPRM 用户可用；审计员可以查看但无法操作。</p>

    <h3>为供应商豁免 CVE</h3>
    <p>如果某个 CVE 不适用于某供应商，请打开<span class="menu-label">CVE Search</span>，找到该 CVE，然后点击状态列中的豁免图标。输入原因并确认。此后该 CVE 不再计入该供应商的评分，也不会出现在其页面和报告中。发现记录本身会保留：点击豁免标签旁的 X 可移除豁免，该 CVE 将重新计入。两项操作都会连同用户、供应商、CVE 和原因写入审计日志。</p>

    <h3>子处理方集中度</h3>
    <p>打开 <span class="menu-label">Subprocessors</span> 可查看<strong>子处理方集中度（Subprocessor Concentration）</strong>视图：您的供应商声明的每个子处理方，以及有多少家供应商在使用每个子处理方。被多家供应商共用的子处理方会被突出显示——这种共享依赖就是供应链集中度风险。（子处理方是在供应商的详情页面上添加到该供应商的。）</p>
    <p>要一次添加多个，请打开供应商的子处理方选项卡并点击<span class="btn-label">导入 CSV</span>。对话框提供 CSV 模板，包含 Subprocessor name、Domain 和 Description 列。域名已存在的子处理方会关联到该供应商，而不会重复新增；结果会列出每一行。</p>

    <h3>在公开 DNS 中查找第四方</h3>
    <p>供应商的公开 DNS 记录会显示其使用的许多服务，例如电子邮件、服务台或单点登录。管理员在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span> 中启用任务 <strong>Fourth Party Discovery</strong>。该任务每周检查每个供应商一次，只发送 DNS 查询，不会联系供应商。随后，<span class="menu-label">次级处理方</span> &rarr; <span class="menu-label">DNS 中发现</span> 会列出这些服务及其依据的记录。点击<span class="btn-label">添加到子处理方</span>或<span class="btn-label">忽略</span>；已登记的公司会被重复使用，不会新增第二次。发现结果只是线索，不是证据，也不会改变任何评分。</p>
    <p><span class="menu-label">网络安全待办</span>列表会提示有内容需要审核：首轮检查在 1 级供应商中发现的全部内容合为一项；之后，每当有 1 级供应商开始使用新服务时，为其单独添加一项。所有发现均已添加或忽略后，该项即消失。<span class="menu-label">次级处理方</span>旁的数字是所有级别中仍待处理的供应商数量。未决定的发现也会显示在供应商自己的<span class="menu-label">子处理方</span>选项卡中。</p>

    <h3>向使用某个子处理方的所有供应商发送评估</h3>
    <p>当某个子处理方集中了风险时，您可以通过一个操作对依赖它的供应商进行问卷调查：</p>
    <ol class="steps">
        <li>在子处理方列表中，点击该子处理方所在行的 <span class="btn-label">Send Assessment</span>。</li>
        <li>在供应商选择器中，选择使用该子处理方的供应商中应接收评估的那些（或点击 <span class="field-label">Select All Visible</span>），然后继续。</li>
        <li>选择一个 <span class="field-label">Assessment Template</span> 和一个 <span class="field-label">Expires In</span> 时限（14、30、60 或 90 天），然后点击 <span class="btn-label">Assign Assessment</span>。</li>
    </ol>
    <p>每个选定的供应商都会收到问卷的电子邮件（信息请求），并会跟踪提醒，以便后续跟进自动发出。存档中没有电子邮件的供应商会被跳过，任何发送失败都会由提醒任务重试。相同的 <strong>Assign Assessment</strong> 流程也可从技术集中度和 CVE 视图中使用。</p>
</div>

<div class="doc-section" id="tprm-shadow-saas">
    <h2>影子 SaaS 发现</h2>
    <p>发现组织中正在使用但可能未经正式批准或评估的 SaaS 应用。转到 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">模块</span> &rarr; <span class="menu-label">Shadow SaaS</span>。该列表可由 <a href="#shadow-saas-grip">Grip</a> 或 <a href="#shadow-saas-hero">Hero</a> 集成自动填充，未经批准的应用可在 <a href="#zscaler">Zscaler</a> 中阻止。</p>
    <p>连接 Grip 后，Shadow SaaS 会成为一个包含以下页面的分组：<span class="menu-label">应用</span>、<span class="menu-label">新发现</span>、<span class="menu-label">AI 安全</span>、<span class="menu-label">安全态势</span>、<span class="menu-label">身份威胁检测与响应</span> 和 <span class="menu-label">请求</span>。</p>
</div>

<div class="doc-section" id="shadow-saas-requests">
    <h2>Shadow SaaS 请求方式</h2>
    <p>当您发现无人批准的应用时，可以询问使用它的人员用它来做什么。<span class="field-label">Shadow SaaS 请求方式</span> 决定询问的方式：通过 <strong>Grip</strong>，或使用此处介绍的 <strong>FairTPRM</strong> 自有请求邮件。</p>
    <h3>设置（管理员）</h3>
    <ol class="steps">
        <li>在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">Shadow SaaS</span> 中，将 <span class="field-label">Shadow SaaS 请求方式</span> 设为 <strong>FairTPRM</strong>，然后点击 <span class="btn-label">保存请求方式</span>。</li>
        <li>在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">电子邮件设置</span> 中，打开 <strong>Shadow SaaS</strong> 选项卡。输入表单返回时要通知的人员、链接的有效天数，以及邮件提供的选项（最多 4 个按钮）。默认选项为“个人使用”和“业务使用”。每个按钮打开一个来自模板生成器的表单。</li>
    </ol>
    <h3>发送请求</h3>
    <ol class="steps">
        <li>打开 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">模块</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">请求</span>，然后点击 <span class="btn-label">新建请求</span>。</li>
        <li>选择应用，输入使用该应用的人员的电子邮件地址，如有需要可添加备注。点击 <span class="btn-label">发送请求</span>。</li>
        <li>每个人都会收到自己的限时链接，并选择其使用该应用的方式。“用户请求”表单以签署的声明结束；“引入”表单则为该应用启动供应商引入。</li>
    </ol>
    <h3>做出决定</h3>
    <p>按 <span class="field-label">待审核</span>、<span class="field-label">等待用户</span>、<span class="field-label">已批准</span>、<span class="field-label">已拒绝</span> 或 <span class="field-label">已关闭</span> 筛选列表，然后打开请求做出决定：</p>
    <ul>
        <li><span class="btn-label">批准</span> 或 <span class="btn-label">批准并入驻</span>，后者还会根据该应用创建一个草稿供应商。</li>
        <li><span class="btn-label">拒绝</span>。决定之后可以撤销，但须注明原因。</li>
        <li><span class="btn-label">取消</span> 无人答复的请求；其链接随即失效。管理员还可以删除请求。</li>
    </ul>
</div>

<div class="doc-section" id="shadow-saas-privacy-alerts">
    <h2>Shadow SaaS 隐私警报</h2>
    <p>转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">电子邮件设置</span> 并打开 <strong>Shadow SaaS</strong> 选项卡，以配置隐私风险上升提醒。</p>
    <p>启用后，每当应用程序的 AI 评估隐私风险等级上升时，系统会向收件人列表发送电子邮件通知。您可以选择：</p>
    <ul>
        <li><strong>任何上升</strong>——只要等级上升就发出警报（例如，从低到中，或从中到高）。</li>
        <li><strong>仅升至高风险</strong>——仅在等级达到高时发出警报。</li>
    </ul>
    <p>收件人以逗号分隔的电子邮件地址列表形式输入。此功能适用于希望在 Shadow SaaS 应用隐私风险恶化时获得主动通知的安全团队。</p>
</div>



<!-- ================================================================
     VENDOR ONBOARDING & PROCUREMENT
     ================================================================ -->
<div class="doc-section" id="onboarding-workflow">
    <h2>供应商入驻与采购入驻</h2>
    <p><strong>供应商入驻申请</strong>是新供应商进入平台的方式，通过一系列<strong>状态</strong>从初始草稿推进至最终决策。在网络安全团队审查供应商之前，该供应商必须首先通过您的<strong>采购流程完成入驻</strong>并获得有效的<strong>供应商 ID（VID）</strong>。本节将解释原因及具体操作方式。</p>

    <h3>入驻流程（状态）</h3>
    <table class="doc-table">
        <tr><th>状态</th><th>含义</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>申请正在填写中，尚未提交审查。</td></tr>
        <tr><td><span class="status-label">Submitted</span></td><td>申请已通过提交检查，已发送给网络安全团队。</td></tr>
        <tr><td><span class="status-label">In Review</span></td><td>网络安全团队正在审查供应商。</td></tr>
        <tr><td><span class="status-label">AI Review</span></td><td>该供应商的服务使用 AI，正处于专属 AI 审查阶段（请参阅 <a href="#ai-review">AI 审查</a>）。</td></tr>
        <tr><td><span class="status-label">Evaluation</span></td><td>供应商正在进行试用或评估。</td></tr>
        <tr><td><span class="status-label">Approved</span></td><td>供应商已获批准并完成入驻。</td></tr>
        <tr><td><span class="status-label">Rejected</span></td><td>供应商未获批准。</td></tr>
        <tr><td><span class="status-label">Inactive</span></td><td>供应商不再活跃。</td></tr>
    </table>

    <h3>查找您的供应商申请</h3>
    <p>前往 <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Stakeholders</span> &rarr; <span class="menu-label">Vendor Onboarding</span>。您将看到供应商的可搜索列表，包含其状态和快捷操作。显示的列和操作取决于您的角色：例如，采购看不到等级和安全评分列，且只有 View 操作。使用顶部的筛选标签（例如 <strong>All</strong>、<strong>Approved</strong>、<strong>Review</strong>）缩小列表范围。使用 <span class="btn-label">+ New Request</span> 开始添加新供应商。</p>
    <figure class="doc-figure">
        <img src="app/docs/vendor-onboarding-list.png" alt="Vendor Onboarding Requests list" loading="lazy">
        <figcaption><strong>供应商入驻列表。</strong>搜索、筛选标签和每个供应商的操作按钮。<strong>Review</strong> 筛选标签是一个综合视图，同时显示 <em>In Review</em> 和 <em>AI Review</em> 状态的供应商。</figcaption>
    </figure>

    <h3 id="procurement-onboarding">每个供应商在审查前需要满足的两个条件</h3>
    <p>打开供应商，查看<strong>供应商信息</strong>卡片。两个字段决定供应商是否可以提交进行网络安全审查：</p>
    <ul>
        <li><strong>Procurement Onboarding</strong> &mdash; 一个是/否字段，回答<em>"该供应商是否已完成采购入驻？"</em>必须设置为<strong>是</strong>。</li>
        <li><strong>Vendor ID（VID）</strong> &mdash; 采购系统分配给供应商的 4&ndash;8 位数字标识符，必须是有效的 4&ndash;8 位数字。</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/vendor-info-card.png" alt="Vendor Information card showing Procurement Onboarding and Vendor ID fields" loading="lazy">
        <figcaption><strong>供应商信息卡片。</strong>提交供应商之前，<strong>供应商 ID (VID)</strong> 和采购入职字段都需要填写。<em>注意：</em>早期版本的模板可能仍将此字段称为 <strong>"VSU Onboarded"</strong>；它们是同一个字段。</figcaption>
    </figure>

    <h3>提交供应商进行审查</h3>
    <ol class="steps">
        <li>从 <span class="menu-label">Vendor Onboarding</span> 列表中打开供应商（申请必须处于 <strong>Draft</strong> 状态）。</li>
        <li>在<strong>供应商信息</strong>卡片中，将 <span class="field-label">Procurement Onboarding</span> 设置为<strong>是</strong>，并输入有效的 <span class="field-label">Vendor ID（VID）</span>（4&ndash;8 位数字）。保存更改。采购用户可以设置这两个字段。</li>
        <li>点击 <span class="btn-label">Submit for Review</span>。系统将要求您确认：<em>"Submit this vendor for review? The vendor must have a valid VID and be onboarded at VSU."</em>这适用于供应商页面上的按钮。通过引入表单提交的请求不需要这两项，因为新供应商通常在采购部门能够创建供应商 ID 之前就先接受审查。</li>
        <li>如果两项检查都通过，状态将变为 <strong>Submitted</strong>，网络安全团队会看到该供应商已提交。不会发送电子邮件。</li>
    </ol>
    <div class="callout callout-danger">
        <strong>如果提交被阻止，</strong>您将看到以下消息之一：
        <ul style="margin:8px 0 0;">
            <li>"Cannot submit: Vendor must be onboarded at VSU before submission. Please complete the onboarding assessment with VSU details." &rarr; 请将 <strong>Procurement Onboarding</strong> 设置为<strong>是</strong>。</li>
            <li>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits). Please complete the onboarding assessment with the VSU Vendor ID." &rarr; 请输入有效的 4&ndash;8 位 <strong>Vendor ID</strong>。</li>
        </ul>
        请参阅 <a href="#troubleshooting">故障排除</a>了解此规则存在的原因。
    </div>
</div>

<div class="doc-section" id="custom-onboarding">
    <h2>自定义入驻字段与自定义数据标签页</h2>
    <p>标准供应商字段（名称、域名、层级、VAT 等）可满足大多数需求，但每个组织都有一些额外要跟踪的内容。引入模板可以定义没有对应标准供应商列的<strong>自定义字段</strong>。其值按供应商采集，并显示在供应商的<strong>自定义数据</strong>选项卡上。</p>

    <h3>自定义值的存放位置：自定义数据标签页</h3>
    <p>从 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">利益相关者</span> &rarr; <span class="menu-label">供应商引入</span> 打开一个供应商。其他供应商选项卡旁有一个<strong>自定义数据</strong>选项卡。它始终包含问卷答复人；如果引入模板定义了自定义字段，它还会列出该供应商的自定义字段值，并显示已存档的数量。进行更改后，点击该选项卡上的保存按钮。字段按其模板章节分组。有权查看但无权编辑某字段的用户会看到它标有 <em>（仅查看）</em>。</p>

    <h3>定义自定义字段（管理员）</h3>
    <p>自定义字段其实就是<strong>入驻（Onboarding）</strong>类别模板上的一个问题，其 <span class="field-label">Field Name</span> <em>不是</em>内置供应商列。共有两个步骤，均在管理门户中完成：</p>
    <ol class="steps">
        <li><strong>注册字段名称。</strong>前往 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span>，点击 <span class="btn-label">+ Add Field</span>，添加您的自定义字段（小写字母、数字和下划线；例如 <code>data_residency_region</code>）。选择列类型（文本、数字、日期等）和 <span class="field-label">Onboarding</span> 类别。</li>
        <li><strong>添加映射到它的问题。</strong>在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Template Builder</span> 中，打开您的入驻模板，添加一个问题，并将其 <span class="field-label">Field Name</span> 设置为您刚刚注册的字段。请参阅 <a href="#admin-templates">评估模板构建器</a>。</li>
    </ol>

    <h3>用于更丰富答案的新字段类型</h3>
    <p>除了现有的文本、数字、日期、下拉和单选类型外，问题（自定义或标准）现在还可以使用：</p>
    <table class="doc-table">
        <tr><th>类型</th><th>供应商看到的内容</th></tr>
        <tr><td><strong>Checkboxes</strong></td><td>多选列表 &mdash; 勾选所有适用的选项。</td></tr>
        <tr><td><strong>Button Group (Multi)</strong></td><td>同样的多选，以一排切换按钮的形式显示。</td></tr>
        <tr><td><strong>Phone</strong></td><td>带国家代码和国旗选择器的电话号码（请参阅 <a href="#question-types">电话和 VAT 问题类型</a>）。</td></tr>
        <tr><td><strong>VAT Number</strong></td><td>带二次输入和实时 VIES 验证的欧盟 VAT 编号（请参阅 <a href="#question-types">电话和 VAT 问题类型</a>）。</td></tr>
    </table>
    <p>对应的单选类型（<strong>Dropdown</strong>、<strong>Radio Buttons</strong>、<strong>Button Group</strong>）仍然可用。多选类型需要一个 <span class="field-label">Options</span> 列表（每行一个）。</p>

    <h3>控制谁可以查看和编辑字段（基于角色的访问控制）</h3>
    <p>在入驻模板上，每个<strong>自定义</strong>章节和问题都带有两个角色控制，因此您可以让不该看到敏感字段的人无法看到：</p>
    <ul>
        <li><span class="field-label">Visible to Roles</span> &mdash; 哪些角色可以<em>查看</em>该字段。</li>
        <li><span class="field-label">Visible and Editable Roles</span> &mdash; 哪些角色可以<em>编辑</em>该字段。</li>
    </ul>
    <div class="callout callout-info">
        <strong>自定义字段默认私有。</strong>与标准问题不同，自定义字段在您授予某个角色之前一直处于隐藏状态。在授予某角色之前，只有超级管理员可以查看或编辑它。对于不允许查看的用户，其无法看到的字段会从自定义数据标签页、供应商页面、CSV 导出和 API 中排除。（这种"仅授予可见"的默认设置适用于自定义字段；标准入驻问题从不以这种方式受到限制。）
    </div>
    <p>只有当章节的授予和问题的授予都允许某人时，此人才能看到该问题，因此您可以隐藏整个章节，也可以只隐藏其中的个别字段。</p>

    <h3>导出和 API 中的自定义值</h3>
    <ul>
        <li><strong>CSV 导出。</strong>在 <span class="menu-label">Vendor Onboarding</span> 列表上，<span class="btn-label">Export CSV</span>（管理员和 Cyber TPRM）现在会在标准列旁边为每个自定义字段添加一列，命名为 <code>custom:&lt;field_name&gt;</code>。</li>
        <li><strong>REST API。</strong>单个供应商的响应（<code>GET /vendors/{id}</code>）包含一个 <code>custom_onboarding_data</code> 数组；每个条目具有 <code>field_name</code>、<code>label</code>、<code>value</code>、<code>type</code>、<code>section</code> 和 <code>template_name</code>。</li>
    </ul>
    <p>两者都从与自定义数据标签页相同的位置读取，并遵循相同的基于角色的可见性——调用方（或 API 密钥所有者）无法看到的字段会被置空或省略。</p>
</div>

<div class="doc-section" id="ai-review">
    <h2>供应商 AI 审查</h2>
    <p>一些供应商提供使用人工智能的服务。这些供应商可能带来不同的风险，因此专门的 <strong>AI 审查</strong>状态会在审查过程中单独跟踪它们。</p>

    <h3>供应商如何进入 AI 审查</h3>
    <p>在<strong>供应商信息</strong>卡片上有一个 <span class="field-label">Services Use AI</span> 字段。当此字段设置为<strong>是</strong>时，授权审查员（<strong>Cyber TPRM</strong> 用户或<strong>管理员</strong>）将在该字段正下方看到 <span class="btn-label">Force AI Review</span> 链接。</p>
    <ol class="steps">
        <li>打开供应商并确认 <span class="field-label">Services Use AI</span> 设置为<strong>是</strong>。</li>
        <li>点击 <span class="btn-label">Force AI Review</span>，确认提示：<em>"Force this vendor into AI Review?"</em></li>
        <li>供应商的状态变为 <strong>AI Review</strong>。</li>
    </ol>
    <div class="callout callout-info">
        <strong>为何链接可能不显示？</strong><strong>Force AI Review</strong> 链接仅在以下条件全部满足时显示：（1）您有审批权限，（2）<strong>Services Use AI</strong> 为<strong>是</strong>，（3）供应商尚未处于 AI Review 状态。如果不是“是”，请先在供应商上进行设置。
    </div>
    <p>在 <a href="#procurement-cyber-status">采购网络安全状态</a>页面和供应商列表的 <strong>Review</strong> 筛选器中，处于 <strong>In Review</strong> 和 <strong>AI Review</strong> 状态的供应商会一起显示——因此正在进行 AI 审查的供应商不会因此被隐藏。</p>
</div>

<div class="doc-section" id="procurement-cyber-status">
    <h2>采购网络安全状态</h2>
    <p><strong>网络安全状态</strong>页面为<strong>采购团队</strong>提供一个简洁、实时的视图，显示网络安全团队正在审查哪些供应商以及每个供应商的最新进展——无需访问完整的安全工具。网络安全团队发布简短的带日期更新；采购团队在此处（以及每周电子邮件中）查阅。</p>
    <p>从 <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Procurement</span> &rarr; <span class="menu-label">Cyber Status</span> 打开。<strong>Procurement</strong>、<strong>Legal</strong>、<strong>Cyber TPRM</strong> 和<strong>管理员</strong>用户均可访问。</p>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status.png" alt="Procurement Cyber Status page" loading="lazy">
        <figcaption><strong>Procurement &rarr; Cyber Status。</strong>列出所有状态为 <em>In Review</em> 或 <em>AI Review</em> 的供应商，以及更新次数和最近更新日期。当没有供应商处于审查中时，表格被替换为"No vendors in review"提示。</figcaption>
    </figure>

    <h3>查阅供应商的更新历史</h3>
    <ol class="steps">
        <li>在<strong>待审查供应商</strong>表格中点击供应商名称。</li>
        <li><strong>采购更新历史</strong>面板打开，按时间倒序显示所有更新：日期和时间、撰写者、当时供应商的状态，以及更新内容。</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status-updates.png" alt="Procurement Update History for a vendor in review" loading="lazy">
        <figcaption><strong>供应商的更新历史。</strong>点击供应商名称可打开其<strong>采购更新历史</strong>。每条记录显示日期和时间、作者、记录时供应商状态的标签，以及网络安全团队的备注——让采购团队清楚地了解每项审查的进展。历史记录较长时，可使用 <em>Show&nbsp;per&nbsp;page</em> 控件进行分页。</figcaption>
    </figure>

    <h3>网络安全审查员：向采购团队发布更新</h3>
    <p>Cyber TPRM 用户和管理员可以一次为一个或多个供应商发布更新：</p>
    <ol class="steps">
        <li>在<strong>网络安全状态</strong>页面，勾选您要更新的每个供应商旁边的复选框。</li>
        <li>点击 <span class="btn-label">Provide Procurement with Update</span>。</li>
        <li>在<strong>向采购提供更新</strong>窗口中，在 <span class="field-label">Update</span> 框中输入您的备注。</li>
        <li>可选地使用 <span class="field-label">Change status</span> 将供应商推进到下一阶段（例如推进至 <strong>Evaluation</strong>、<strong>Approved</strong> 或 <strong>Rejected</strong>）。若只添加备注，保留 <em>Keep current status</em>。</li>
        <li>点击 <span class="btn-label">Save Update</span>，更新将记录到所有选定的供应商上。</li>
    </ol>

    <h3>每周采购摘要邮件</h3>
    <p>为了在无需任何人登录的情况下保持采购团队知情，平台可以发送<strong>每周摘要</strong>电子邮件，列出所有待审查供应商及其最新更新。默认情况下，此邮件<strong>每周一上午 7:00</strong> 发送。</p>
    <ol class="steps">
        <li>管理员前往 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span>，点击<strong>采购</strong>选项卡，找到<strong>采购更新摘要</strong>选项。</li>
        <li>将 <span class="field-label">Enable Procurement Digest</span> 设置为<strong>已启用</strong>，并在 <span class="field-label">Digest Recipients</span> 中输入一个或多个邮件地址（用逗号分隔）。</li>
        <li>点击 <span class="btn-label">Save Settings</span>。您也可以点击 <span class="btn-label">Send digest now</span> 立即发送一封进行测试。</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-scheduler.png" alt="Admin Scheduler showing the Procurement Update Digest job" loading="lazy">
        <figcaption><strong>Admin &rarr; Scheduler。</strong><strong>Procurement Update Digest</strong> 任务（靠近列表底部）每周运行一次。调度器是管理员启用、禁用和设置所有自动化任务时间的地方。</figcaption>
    </figure>
</div>

<!-- ================================================================
     INTEGRATIONS: GRIP, HERO, ZSCALER
     ================================================================ -->
<div class="doc-section" id="shadow-saas-grip">
    <h2>Grip 影子 SaaS 集成</h2>
    <p>“Shadow SaaS”指员工使用但从未经过正式批准的云应用。<strong>Grip Security</strong> 是一项发现此类应用的服务。连接您的 Grip 账户后，平台会自动拉取 Grip 发现的应用，以及每个应用的使用人数、风险评分和安全警报，并将它们列在您的 <a href="#tprm-shadow-saas">Shadow SaaS</a> 页面上。</p>
    <p>管理员在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> 的 <strong>Grip</strong> 标签页中进行配置。Grip 是两个影子 SaaS 提供商之一（另一个是 <a href="#shadow-saas-hero">Hero</a>），每次只能启用其中一个。</p>

    <h3>连接 Grip（分步操作）</h3>
    <ol class="steps">
        <li>在 Grip 中，创建一个 <strong>API 令牌</strong>，并记下租户的基础 URL（以 <code>/public/saas</code> 结尾，例如 <code>https://tenant.dep.grip.security/public/saas</code>）。</li>
        <li>在平台中，前往 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>，找到 <strong>Grip Security Connection</strong> 卡片。</li>
        <li>勾选 <span class="field-label">Enable Grip Security integration</span>。</li>
        <li>将租户 URL 粘贴到 <span class="field-label">Server (Tenant Base URL)</span>，将令牌粘贴到 <span class="field-label">API Token</span>。</li>
        <li>点击 <span class="btn-label">Save Configuration</span>，然后点击 <span class="btn-label">Test Connection</span> 确认。成功消息类似于 <em>"Connected to Grip — sample returned 1 record(s)"</em>。</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grip-card.png" alt="Grip Security Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Grip Security Connection。</strong>输入您的租户 URL 和 API 令牌，保存后进行测试。</figcaption>
    </figure>

    <h3>自动保持数据更新</h3>
    <p>使用共享的<strong>计划重新加载</strong>卡片（位于提供商标签页下方）来按计划刷新已启用提供商的数据。勾选 <span class="field-label">Enable scheduled rehydration</span> 并输入 <span class="field-label">Schedule (cron expression)</span>——例如 <code>0 2 * * *</code> 表示每天凌晨 2 点；卡片会以通俗易懂的语言显示您所输入的计划摘要。任务将自动安装到系统调度器中（无需手动配置服务器），并在重启后持续生效。您也可以点击 <span class="btn-label">Run Now</span> 立即刷新。同一计划适用于当前启用的任一提供商（Grip 或 Hero）。</p>

    <h3>之后您将看到的内容</h3>
    <p>发现的应用将以<strong>待处理</strong>条目的形式出现在 <span class="menu-label">Shadow SaaS</span> 页面，附带风险评分（以 1&ndash;5 分制显示）、类别和用户数量。对于待处理的应用，您可以<strong>拒绝</strong>（Deny）（标记为未经授权，并可选择在 Zscaler 中封锁）或<strong>忽略</strong>（Dismiss）。要将应用作为供应商入驻，请勾选它们并点击 <span class="btn-label">Onboard Selected</span>。您已拒绝的应用会显示<strong>允许</strong>（Allow）按钮，点击后会将其作为供应商入驻并解除 Zscaler 封锁。连接 Grip 期间，“忽略”按钮的名称为<strong>容许</strong>（Tolerate），状态显示为<strong>已容许</strong>（Tolerated）。</p>
    <figure class="doc-figure">
        <img src="app/docs/shadow-saas.png" alt="Shadow SaaS list page" loading="lazy">
        <figcaption><strong>影子 SaaS 页面。</strong>已发现和导入的应用，包含风险信息和操作按钮。已作为供应商入驻的应用在后续同步中会被跳过，您忽略或容许的内容会保持该状态，除非其状态在 Grip 中被更改。</figcaption>
    </figure>

    <h3>实时（Live）与本地（Local，缓存）数据源</h3>
    <p>在 Grip Security Connection 卡片上，<span class="field-label">Data source</span> 控制 Grip 页面从何处读取数据：</p>
    <ul>
        <li><strong>Live</strong> &mdash; 每个页面都调用 Grip API。始终为最新数据，但对 API 的负载更重。</li>
        <li><strong>Local (Hydrated/cached)</strong> &mdash; 从平台数据库中保存的 Grip 数据副本提供数据。对 API 的负载更轻。在 Local 模式下，每次同步都会<strong>完全刷新</strong>该副本；两次同步之间，页面从快照提供数据，而不调用 Grip。</li>
    </ul>

    <h3>观察和控制同步</h3>
    <p>同步运行时，<strong>Last Sync</strong> 卡片会显示实时进度读数——<em>&ldquo;Hydrating per-app rosters &mdash; NN% (D / T apps)&rdquo;</em>——在其上方有一个 <span class="btn-label">Stop Sync</span> 按钮，可协作式取消本次运行。要彻底清除本地提供的 Grip 数据，请使用同一卡片上的 <span class="btn-label">Truncate Data</span>：它会清空 Grip 镜像表、影子 SaaS 列表上的 Grip 行，以及标记在供应商记录上的 Grip 遥测数据（SaaS 数据标签页）。您的同步历史会被保留，下次同步会从 Grip 重新加载所有内容。</p>

    <h3>SecurityScorecard (SSC) 评级</h3>
    <p>连接 Grip 后，<strong>SSC</strong> 列会在影子 SaaS 列表、供应商 SRS 列表以及供应商的 SaaS 数据标签页上显示每个应用或供应商的 <strong>SecurityScorecard</strong> 字母评级（A&ndash;F）。它仅在启用 Grip 时显示。</p>

    <h3>供应商 &ldquo;SaaS 数据&rdquo; 标签页</h3>
    <p>当某个供应商与 Grip 发现的应用相匹配时，该供应商页面上会出现一个只读的 <strong>SaaS Data</strong> 标签页，无需离开供应商即可呈现同步期间收集的 Grip 遥测数据：<strong>First Discovered</strong>（首次发现）、<strong>Active Accounts</strong>（活跃账户，链接到受影响用户列表）、<strong>Last Known Usage</strong>（最近已知使用）、应用分类、<strong>Security Scorecard</strong> 评级、类别、AI 深度、合规信号，以及 SAML/MFA 支持情况。</p>

    <h3>Grip 违规警报</h3>
    <p>Grip 还可以将安全事件输入到平台中。在连接卡片上勾选 <span class="field-label">Flow Grip breach information into Breach / Cyber Alerts</span>，Grip 的 &ldquo;Security Incident Detected&rdquo; 警报就会在每次同步时写入您的 <a href="#breach-alerts">违规/网络安全警报</a>列表。（这还需要在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span> 下启用违规/网络安全警报功能。）</p>
    <div class="callout callout-info">
        <strong>个人数据在静态存储时加密。</strong>缓存的 Grip 数据中的姓名、电子邮件地址和其他个人详细信息在数据库中被加密，仅在应用中显示或由 API 返回时才解密。这是自动进行的，无需任何配置。
    </div>
</div>

<div class="doc-section" id="posture-management-role">
    <h2>态势管理角色（Grip）</h2>
    <p>Grip 检查您已连接的 SaaS 租户（例如 Okta 租户或 Microsoft 365 租户）的安全设置，结果显示在 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">模块</span> &rarr; <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">安全态势</span> &rarr; <span class="menu-label">态势管理</span> 下。借助<strong>态势管理</strong>组，您可以让某人仅访问<em>选定</em>租户的安全态势。例如，Okta 管理员可以查看 Okta 租户的安全态势，而看不到平台中的任何其他内容。仅当 <a href="#shadow-saas-grip">Grip 集成</a>启用时才提供该组。</p>

    <h3>态势管理用户可以看到的内容</h3>
    <ul>
        <li>仅限其租户的<strong>态势管理</strong>：态势评分、租户和安全域卡片、检查列表以及每项检查的发现。无法打开任何其他租户的检查。</li>
        <li>仅限其租户的 <strong>ITDR</strong>（身份威胁）。Grip 不会说明威胁来自哪个租户，因此只有当恰好一个已连接租户来自同一产品时才会显示该威胁（例如 Azure AD 威胁与唯一的 Microsoft 365 租户）。可能属于多个租户的威胁将对其隐藏。</li>
        <li>没有其他影子 SaaS 页面。仅属于 Posture Management 群组的用户在登录后会直接进入态势管理。</li>
        <li>他们无法从 Grip 刷新数据，也无法自行豁免发现；但可以<strong>申请</strong>豁免（见下文）。</li>
    </ul>
    <p>Administrator、Cyber TPRM 和 Auditor 用户仍可查看所有租户，与之前完全相同。</p>

    <h3>授予租户访问权限（分步说明）</h3>
    <ol class="steps">
        <li>前往 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span>，然后点击该用户所在行的 <span class="btn-label">组</span> 按钮。</li>
        <li>勾选 <span class="field-label">Posture Management</span>。群组下方会出现<strong>已连接 SaaS 租户</strong>列表。这些是 Grip 报告了态势检查的租户，并显示每个租户的产品和检查数量。</li>
        <li>勾选此用户可以查看的租户，例如 <em>Okta SSPM</em> 和 <em>O365</em>。</li>
        <li>点击 <span class="btn-label">保存分配</span>。此更改会记录在活动日志中。</li>
    </ol>
    <p>如需稍后更改租户，请打开同一对话框并勾选或取消勾选。将用户从该群组中移除也会移除其租户访问权限。如果未显示任何租户，请先运行 Grip 同步：Grip 返回态势检查后才会列出租户。</p>

    <h3>申请和批准豁免</h3>
    <p>豁免表示某项发现属于已接受的风险，因此不再计入态势评分。态势管理用户可以申请豁免；只有审批人才能授予豁免。</p>
    <ol class="steps">
        <li>用户打开一项检查，勾选发现，填写 <span class="field-label">理由</span>，可选择设置到期日期，然后点击 <span class="btn-label">为所选项申请豁免</span>。</li>
        <li>这些发现会显示 <strong>等待审批</strong>。申请尚不会改变任何内容：检查保持其状态，评分也保持不变。用户可以 <span class="btn-label">撤回</span> 待处理的申请。</li>
        <li>审批人（Administrator 和 Cyber TPRM）会在态势管理页面上看到 <strong>等待您审批的豁免请求</strong>，并在侧边栏中态势管理旁看到计数。他们打开该检查并点击 <span class="btn-label">批准</span>，或点击 <span class="btn-label">拒绝</span> 并可选填原因。</li>
        <li>批准时，平台会先确认 Grip 仍在报告该发现且到期日期仍然有效，然后创建豁免。豁免会显示申请人。如果 Grip 不再报告该发现，则改为关闭该申请。</li>
    </ol>
    <p>用户可以在态势管理页面的 <strong>您的豁免请求</strong> 下查看其申请的结果以及给出的任何原因。</p>

    <h3>电子邮件通知</h3>
    <p>启用电子邮件后，每个新申请都会通过电子邮件发送给可查看所有租户的每位审批人，每项决定也会通过电子邮件发回给申请人。撤回申请不会发送任何邮件。邮件会注明检查和租户并链接到该检查，但绝不会注明发现本身，因为发现可能识别出具体人员。邮件措辞可在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">邮件设置</span> &rarr; <strong>Shadow SaaS</strong> 下编辑（模板 <em>Posture Waiver Requested</em> 和 <em>Posture Waiver Decided</em>）。</p>
    <p>如需停止这些邮件，请在同一标签页取消勾选 <span class="field-label">发送态势豁免邮件</span>。请求和审批仍照常进行，只是不再发送邮件。</p>
    <p>如需将新请求发送到指定地址（例如共享邮箱），请在同一标签页的 <span class="field-label">豁免请求收件人</span> 中填写，用逗号分隔。该栏为空时，向每位可查看所有租户的审批人发送。审批结果邮件始终发送给申请人。</p>

    <h3>ACL 群组页面上的权限</h3>
    <p><span class="menu-label">管理</span> &rarr; <span class="menu-label">ACL 群组</span> 显示<strong>态势管理（Grip）</strong>部分，其中有三项权限：</p>
    <table class="doc-table">
        <tr><th>权限</th><th>允许的操作</th></tr>
        <tr><td><code>posture.view</code></td><td>查看授予该用户的租户的态势管理和 ITDR</td></tr>
        <tr><td><code>posture.waiver_request</code></td><td>为这些租户的发现申请豁免</td></tr>
        <tr><td><code>posture.waiver_approve</code></td><td>批准或拒绝豁免申请</td></tr>
    </table>
    <p>Posture Management 群组拥有查看和申请权限；Administrator 和 Cyber TPRM 拥有全部三项权限；Auditor 拥有查看权限。内置群组无法更改，但您可以创建自定义群组并为其授予这些权限。拥有 <code>posture.view</code> 的自定义群组也会在组对话框中获得租户列表。</p>

    <h3>仪表板卡片</h3>
    <p>连接 Grip 后，仪表板可以显示 <strong>态势管理</strong> 卡片，其中包含态势评分、未通过的检查数量以及已连接租户的数量。审批人还会看到有多少豁免申请正在等待处理；其他用户会看到有多少高严重性检查未通过。态势管理用户只能看到其自身租户的数据。在 <span class="menu-label">Profile</span> &rarr; <strong>仪表板模块</strong> 下选择要显示的卡片（最多 10 个）。</p>
</div>

<div class="doc-section" id="shadow-saas-hero">
    <h2>Hero 影子 SaaS 集成</h2>
    <p><strong>HERO Security</strong> 是另一种影子 SaaS 提供商。您可以连接 HERO 账户（而非 Grip），平台将把 HERO 发现的供应商——包括状态、风险评分、最活跃联系人和用户数量——拉取到同一个 <a href="#tprm-shadow-saas">影子 SaaS</a> 列表中。Grip 和 Hero <strong>互斥</strong>：启用 Hero 会自动禁用 Grip（反之亦然），因此列表始终只由一个提供商提供数据。</p>
    <p>管理员在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> 的 <strong>Hero</strong> 标签页中进行配置。</p>

    <h3>连接 Hero（分步操作）</h3>
    <ol class="steps">
        <li>在 HERO 管理面板中，创建一个 <strong>API 客户端</strong>，并复制其 <strong>Client ID</strong> 和 <strong>Client Secret</strong>（密钥仅显示一次）。</li>
        <li>在平台中，前往 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span>，打开 <strong>Hero</strong> 标签页，找到 <strong>HERO Security Connection</strong> 卡片。</li>
        <li>勾选 <span class="field-label">Enable HERO Security integration</span>（这将禁用 Grip）。</li>
        <li>除非另有说明，保持 <span class="field-label">Server (Base URL)</span> 为 <code>https://api.herosecurity.ai/stable</code>，并粘贴您的 <span class="field-label">Client ID</span> 和 <span class="field-label">Client Secret</span>。</li>
        <li>点击 <span class="btn-label">Save Configuration</span>，然后点击 <span class="btn-label">Test Connection</span>。成功消息类似于 <em>"Connected to HERO — sample returned 1 record(s)"</em>。</li>
    </ol>

    <h3>之后您将看到的内容</h3>
    <p>HERO 供应商以与 Grip 应用相同的方式出现在 <span class="menu-label">Shadow SaaS</span> 页面——作为<strong>待处理</strong>条目，您可以拒绝或忽略它们，或使用 <span class="btn-label">Onboard Selected</span> 将其作为供应商入驻。对于每个供应商，平台记录：</p>
    <ul>
        <li><strong>风险评分（1&ndash;5）</strong> &mdash; 根据 HERO 对该供应商发现的最严重未解决安全问题推导（严重 = 5，低 = 2；没有未解决问题的供应商不评分）。与 Grip 使用相同的 1&ndash;5 分制。</li>
        <li><strong>关系经理</strong> &mdash; 观察到的该供应商最活跃联系人（邮件活动量最高的用户）。</li>
        <li><strong>用户数量</strong> &mdash; 观察到与该供应商交互的用户数量。</li>
        <li><strong>风险类型</strong> &mdash; HERO 参与信号（授权、活动、商业参与）的摘要以及未解决问题数量。</li>
    </ul>
    <p>其他来源提供的某些列（应用类别、MFA 支持、泄露历史、流量数据、文件共享）不在 HERO API 范围内，因此 Hero 来源的条目中这些列保持空白。</p>

    <div class="callout callout-info">
        <strong>关于同步时间的提示。</strong>HERO 按供应商逐一返回数据，且对请求有速率限制，因此大型租户的完整刷新可能需要在后台运行几分钟。计划任务和"立即运行"都会自动控制节奏，以保持在 HERO 的限制范围内。
    </div>
</div>

<div class="doc-section" id="zscaler">
    <h2>Zscaler 封锁集成</h2>
    <p><strong>Zscaler</strong> 是一种可以封锁网站访问的网络安全服务。通过此集成，当您在影子 SaaS 页面<strong>拒绝</strong>一个未经授权的应用时，平台可以自动将该应用的网络域名添加到您的 Zscaler 账户封锁列表中——使人们无法再访问该网站。之后点击<strong>允许</strong>会将该应用作为供应商入驻并解除封锁。</p>
    <p>管理员在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> 的 <strong>Zscaler Connection</strong> 卡片中进行配置。</p>

    <h3>连接 Zscaler（分步操作）</h3>
    <ol class="steps">
        <li>在 Zscaler（ZIdentity）中，创建一个 <strong>API 客户端</strong>，并复制其 <strong>Client ID</strong> 和 <strong>Client Secret</strong>。记下您的<strong>虚荣域名</strong>（<code>.zslogin.net</code> 之前的部分）。</li>
        <li>在 ZIA 中，创建（或选择）一个<strong>自定义 URL 类别</strong>，被封锁的域名将被添加到该类别，并记下其确切名称。</li>
        <li>在平台的 <strong>Zscaler Connection</strong> 卡片中，勾选 <span class="field-label">Enable Zscaler URL-Category blocking on Deny</span>。</li>
        <li>填写 <span class="field-label">API URL</span>（默认 <code>https://api.zsapi.net</code>）、<span class="field-label">ZIdentity Vanity Domain</span>、<span class="field-label">Client ID</span>、<span class="field-label">Client Secret</span> 和 <span class="field-label">URL Category</span> 名称。</li>
        <li>点击 <span class="btn-label">Save Configuration</span>，然后点击 <span class="btn-label">Test Connection</span> 确认凭据有效。</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/zscaler-card.png" alt="Zscaler Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Zscaler Connection。</strong>启用后，在影子 SaaS 应用上点击 <strong>Deny</strong> 按钮会将其域名添加到您在此指定的 URL 类别中。该类别必须已在 Zscaler 中存在。</figcaption>
    </figure>
    <div class="callout callout-info">
        <strong>如果封锁功能已关闭，</strong>拒绝应用只会在平台中将其标记为未经授权；不会向 Zscaler 发送任何内容。您将看到 <em>"Marked unsanctioned. Zscaler integration is not enabled; domain was not blocked."</em>
    </div>
</div>


<div class="doc-section" id="breach-alerts">
    <h2>违规/网络安全警报</h2>
    <p><strong>泄露 / 网络警报</strong>页面将您供应商供应链的泄露和威胁情报信号集中在一处。从 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">泄露 / 网络警报</span> &rarr; <span class="menu-label">泄露警报</span> 打开；红色徽标显示新警报的数量。管理员、网络 TPRM 用户和审计员可以查看。</p>

    <h3>警报的来源</h3>
    <p>警报包括由 AI 违规和 OSINT 扫描器发现的违规（请参阅 <a href="#admin-ai">AI 集成</a>），以及在启用时来自 <a href="#shadow-saas-grip">Grip</a> 的安全事件。每条警报显示受影响的实体、可能受影响的用户、涉及的技术，以及检测到的时间。对于您<strong>尚未</strong>作为供应商入驻的 SaaS 应用上发生的事件，会标记为 <strong>&ldquo;Shadow SaaS&rdquo;</strong> 并注明可能受影响的用户数量；如果该应用之后完成入驻，未来的事件将改为附加到该供应商上。打开警报可查看受影响的供应商，每个都带有链接。</p>

    <h3>谁受到了影响</h3>
    <p>对于来自 Grip 的事件，受影响用户数会链接到该应用的<strong>受影响用户</strong>列表。该列表支持分页和筛选（例如按身份验证方法），并有一个<strong>按姓名或电子邮件搜索</strong>框来查找特定人员。由于该名册以加密方式存储，搜索是在应用中对解密后的数据进行的，因此其工作方式与排序和分页相同。</p>

    <h3>批量处理警报</h3>
    <p>管理员和 Cyber TPRM 用户会在列表上获得一个多选工具栏。勾选您想要的警报（或使用 <strong>Check all</strong>），并一次性对所有警报应用某个操作：</p>
    <ul>
        <li><span class="btn-label">Acknowledge</span> &mdash; 将警报标记为已查看。</li>
        <li><span class="btn-label">False Positive</span> &mdash; 将其标记为并非真正的问题。</li>
        <li><span class="btn-label">Delete</span> &mdash; 删除它们。<strong>仅限管理员</strong>，并在执行前需确认。</li>
    </ul>
</div>


<!-- ================================================================
     LEGAL: CCPA AND CONTRACTS (CLM)
     ================================================================ -->
<div class="doc-section" id="legal-overview">
    <h2>法务板块：CCPA 和合同 (CLM)</h2>
    <p>侧边栏的 <span class="menu-label">法务</span> 板块包含两个可选模块。在管理员启用之前，两者均处于关闭状态。</p>
    <ol class="steps">
        <li>转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span>。</li>
        <li>启用 <strong>CCPA 模块</strong>、<strong>合同生命周期管理 (CLM)</strong> 或两者，然后点击 <span class="btn-label">保存功能设置</span>。</li>
        <li>在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">用户</span> 中使用 <span class="btn-label">组</span> 按钮为人员分配适当的组，例如<strong>法务</strong>或<strong>采购</strong>。</li>
    </ol>
    <p>关闭某个模块会隐藏其页面、模板和问题。其数据会保留，重新启用时恢复。</p>
    <h3>各项功能的位置</h3>
    <table class="doc-table">
        <tr><th>页面</th><th>您在此做什么</th><th>谁能看到</th></tr>
        <tr><td><span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">合同 (CLM)</span></td><td>合同列表、新建合同、续约、等待您处理的审批。它链接到仪表板、手册、导入页面和设置</td><td>法务、采购、网络 TPRM、管理员 *</td></tr>
        <tr><td><span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">合同仪表板</span></td><td>图表以及需要关注的合同列表</td><td>相同的人员</td></tr>
        <tr><td><span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">CCPA 供应商</span></td><td>属于 CCPA 范围的供应商、其问卷及差距</td><td>法务、网络 TPRM、管理员</td></tr>
        <tr><td><span class="menu-label">待签署</span>（侧边栏顶部）</td><td>等待您签名的合同</td><td>签署授权人</td></tr>
        <tr><td><span class="menu-label">CLM 设置</span>（在“合同”页面上，或 <span class="menu-label">管理</span> &rarr; <span class="menu-label">CLM 设置</span>）</td><td>访问策略、审批规则、提醒，以及与 Microsoft 365、DocuSign 和 Acrobat Sign 的连接</td><td>管理合同的人员；连接设置仅限管理员</td></tr>
    </table>
    <p>* 这是默认设置。<a href="#legal-clm-access">合同访问策略</a>可以更改谁阅读和谁管理合同。</p>
    <h3>合同从始至终的流程</h3>
    <ol>
        <li>采购或法务<a href="#legal-clm-create">创建合同</a>并上传初稿。</li>
        <li>法务<a href="#legal-clm-ai">对照手册检查合同</a>和供应商风险，并添加缺失的保护条款。</li>
        <li>法务<a href="#legal-contract-portal">与合同相对方共享合同</a>并处理对方的更改。</li>
        <li>同事们在<a href="#legal-clm-final-review">最终审查</a>之后<a href="#legal-clm-approval-rules">批准</a>最终版本。</li>
        <li>合同<a href="#legal-contract-signature">签署</a>后变为“已签署”。</li>
        <li><a href="#legal-clm-renewals">续约提醒</a>及时提醒您续约、重新谈判或发出通知。</li>
    </ol>
</div>

<div class="doc-section" id="legal-ccpa">
    <h2>CCPA 供应商</h2>
    <p><strong>CCPA 模块</strong>帮助您查找并评估根据《加州消费者隐私法》处理加州居民个人信息的供应商。管理员在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中启用它。</p>
    <h3>1. 引入表单提出范围界定问题</h3>
    <p>新的供应商请求会包含<strong>加州隐私 (CCPA)</strong> 部分，其中有五个简短问题：供应商是否会访问加州居民的个人信息，是否进行广告跟踪或将我们的数据用于自身目的，数据是否敏感，供应商是否向我们提供个人数据，以及是否涉及 16 岁以下未成年人或自动化决策。答复决定三件事：</p>
    <ul>
        <li><strong>状态：</strong><span class="status-label">属于 CCPA 范围</span>、<span class="status-label">不属于 CCPA 范围</span> 或 <span class="status-label">未评估</span>。</li>
        <li><strong>风险：</strong>高风险或标准风险。</li>
        <li><strong>可能的角色：</strong>服务提供商或承包商、第三方（出售或共享），或数据来源或数据经纪商。角色由法务确认。</li>
    </ul>
    <p>当供应商被确定属于范围时，它会获得 CCPA 徽标，并向<strong>法务</strong>组发送电子邮件。结果显示在供应商<strong>供应商</strong>选项卡的<strong>加州隐私 (CCPA)</strong> 卡片上。</p>
    <h3>2. 处理 CCPA 供应商列表</h3>
    <p>打开 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">CCPA 供应商</span>。<span class="field-label">属于范围</span>、<span class="field-label">不属于范围</span> 和 <span class="field-label">未评估</span> 选项卡对供应商进行分类。每行显示风险、可能的角色、状态是来自答复还是手动设置、问卷状态以及未解决的差距。在“供应商引入”列表中，<span class="field-label">仅 CCPA</span> 筛选器显示相同的供应商。</p>
    <h3>3. 发送问卷</h3>
    <ol class="steps">
        <li>打开供应商并转到其<strong>评估</strong>选项卡。</li>
        <li>点击 <span class="btn-label">+ 新建评估</span>，然后选择 <strong>CCPA Vendor Privacy Assessment</strong>。</li>
        <li>核对收件人并创建。供应商会通过电子邮件收到链接。</li>
    </ol>
    <p>该问卷有 10 个部分共 60 个问题；不适用于该供应商的问题保持隐藏。它从不自动发送。法务、网络 TPRM 和管理员可以将其发送给任何供应商。</p>
    <h3>4. 弥补差距</h3>
    <p>每个不满足要求的答复都会列为<strong>差距</strong>，并附其法律引用、严重程度以及应向对方提出什么要求的指导。供应商永远看不到此列表。对每项差距记录一个决定并附备注：未解决、整改中、已接受风险、已解决或不适用。管理员和网络 TPRM 用户还可以将差距转为供应商<a href="#tprm-action-plan">行动计划</a>中的后续事项。</p>
    <h3>手动设置状态</h3>
    <p>管理员和网络 TPRM 用户可以在 CCPA 卡片上打开 <span class="field-label">手动设置 CCPA 状态</span>，选择状态并给出原因。手动设置的状态会一直保留，直到您再次选择 <span class="field-label">使用入驻答复</span>。每次更改都会记录。</p>
    <div class="callout callout-info">
        <strong>CCPA 与合同：</strong>当 CLM 也启用时，属于范围的供应商的合同会显示 <strong>CCPA 运行手册</strong>，用于将所需条款写入合同。请参阅<a href="#legal-clm-ai">手册、AI 审查和运行手册</a>。
    </div>
    <div class="callout callout-warning">
        <strong>并非法律意见：</strong>范围界定结果和差距列表帮助您的法律顾问更快地开展工作。它们不能替代法律决定。
    </div>
</div>

<div class="doc-section" id="legal-contracts">
    <h2>合同 (CLM)：状态、版本和批注</h2>
    <p><strong>合同生命周期管理</strong>将每份合同、它的每个版本以及发生在它身上的一切集中保存在一处。管理员在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中启用它；从 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">合同 (CLM)</span> 打开。<a href="#legal-clm-access">合同访问策略</a>决定谁阅读和谁管理合同。</p>

    <h3>状态以及谁可以编辑</h3>
    <p>合同依次经历<strong>受理、起草、法务审查、谈判、审批、待签署、已签署</strong>（或<strong>已到期</strong> / <strong>已终止</strong>）。采购发起请求，可在“受理”和“起草”阶段编辑，然后将其送交法务审查。从“法务审查”到“审批”期间，采购只能查看合同，除非法务用户在 <span class="field-label">采购编辑权限</span> 卡片中为指定人员授予该合同的编辑权限。<strong>待签署</strong>会锁定一个最终版本（其中不留任何修订、批注或隐藏文本）：在法务将合同移回之前，无法上传任何新内容。采购将合同提交法务审查时，该合同的法务负责人（或法务组）会收到电子邮件。</p>

    <h3>版本、比较以及对每个文件的审查</h3>
    <ul>
        <li><strong>上传</strong>来自您方或合同相对方的 Word (.docx) 或 PDF 文件。每个文件都按上传时的原样保存，附带其 SHA-256 指纹，并进行恶意软件扫描。</li>
        <li>每个版本都会自动审查：修订、批注、隐藏文本、宏或外部链接等有风险的内容，以及与其所基于版本相比<strong>未使用修订模式所做的更改</strong>。</li>
        <li><strong>比较</strong>任意两个版本，并下载带有真实修订的 Word 修订对比稿或 PDF 副本。Word 格式会被保留。</li>
        <li><strong>恢复</strong>较早的版本：它会作为新版本再次添加，因此不会丢失任何内容。</li>
    </ul>

    <h3>处理合同相对方的更改</h3>
    <ol class="steps">
        <li>在 <span class="field-label">批注</span> 卡片中，使用 <span class="btn-label">下载 vN 供合同相对方使用</span>，或发送下文所述的安全链接。内部批注不会包含在内，文件中带有指向您所发送版本的隐藏引用。N 是版本号（例如 v7）；您会得到一份可安全发送给供应商的 Word 副本。</li>
        <li>当对方的副本返回时，上传该文件并将 <span class="field-label">基于</span> 保持为自动。它会与您发送的版本匹配，即使您此后又创建了更新的版本。</li>
        <li>在 <span class="field-label">批准或驳回</span> 卡片中，接受或拒绝每一处修订，对于对方未使用修订模式所做的更改勾选 <span class="field-label">恢复我方措辞</span>，或一次性接受或拒绝其余全部更改。您的决定会保存为新版本；对方的文件按收到时的原样保留。</li>
    </ol>

    <h3>批注与备注</h3>
    <p>版本中的 Word 批注会被标记为 <strong>内部</strong> 或 <strong>共享</strong>。只有共享批注会进入提供给合同相对方的副本。您还可以向文档添加批注，或添加一条永远不会写入任何文件的内部备注。在对方发来的文件中，所有批注最初均为内部批注。非本系统用户的批注会列出，并带有一个可共享该人员全部批注的按钮；请共享对方自己的批注，以便对话保留在文件中。</p>

    <h3>AI 审查与提问（可选）</h3>
    <p>法务可以对照自己的手册检查某个版本、就其提问并让系统起草修改。请参阅<a href="#legal-clm-ai">手册、AI 审查和运行手册</a>。</p>

    <h3>活动日志</h3>
    <p>每次上传、下载、状态更改、决定和门户操作都会记录在防篡改日志中：每条记录都与前一条记录链接成链，页面会显示该链是否完整。</p>
</div>

<div class="doc-section" id="legal-clm-create">
    <h2>创建合同并再次找到它</h2>
    <h3>新建合同</h3>
    <ol class="steps">
        <li>打开 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">合同 (CLM)</span>，然后点击<strong>新建合同</strong>。</li>
        <li>输入 <span class="field-label">标题</span> 并选择 <span class="field-label">合同类型</span>：主服务协议 (MSA)、专业服务协议（PSA）、工作说明书 (SOW)、订单、数据处理协议 (DPA)、保密协议 (NDA)、业务伙伴协议 (BAA)、修正案、续约、许可协议、附函或其他。</li>
        <li>在 <span class="field-label">供应商</span> 框中按公司、域名或联系人姓名或电子邮件查找供应商，并<strong>从列表中选择</strong>。仅手动输入的文字不会关联任何供应商。正是这一关联将供应商的风险、保险和 CCPA 状态带入合同。</li>
        <li>填写您知道的 <span class="field-label">合同相对方（法律实体）</span>、金额、币种和日期。法务可以设置 <span class="field-label">法务负责人</span>；还可以设置 <span class="field-label">采购/寻源负责人</span>。</li>
        <li>创建合同。合同从 <span class="status-label">受理</span> 状态开始。在其页面上上传 Word 或 PDF 初稿。</li>
    </ol>
    <h3>合同列表</h3>
    <ul>
        <li><strong>选项卡：</strong><span class="field-label">进行中</span>、<span class="field-label">续约</span>、<span class="field-label">法务审查中</span>、<span class="field-label">待签署</span>、<span class="field-label">已关闭</span> 和 <span class="field-label">全部</span>。搜索框在所有这些选项卡中查找，<span class="btn-label">导出 CSV</span> 下载您看到的列表。</li>
        <li><strong>等待您处理：</strong>请您审批的事项、同事遗留的职责以及删除请求显示在列表上方。</li>
    </ul>
    <h3>合同仪表板</h3>
    <p><span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">合同仪表板</span> 显示进行中的合同、生效中的合同金额、等待签署的事项、未来 90 天内续约或到期的合同、每个阶段耗时多长，以及供应商最常提出异议的手册条款。点击某个条形可打开其背后的合同。<span class="field-label">需要关注</span> 列出有截止日期但尚无决定、通知缺失或迟发、存在保险差距，或超过 30 天没有进展的合同。</p>
    <h3>供采购使用的合同</h3>
    <p><span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">采购</span> &rarr; <span class="menu-label">合同</span> 是另一个页面：它列出随供应商归档的合同文件。已签署的 CLM 合同会自动归档到那里，其到期日期随合同而定，因此法务和采购始终使用同一个日期。</p>
</div>

<div class="doc-section" id="legal-clm-ai">
    <h2>手册、AI 审查、供应商风险和运行手册</h2>
    <h3>手册</h3>
    <p>手册是法务的条款清单，载明对每项条款的立场：首选措辞、可接受的备选措辞和红线。在“合同”页面上通过 <span class="menu-label">手册</span> 打开。条款可以附带标准条款文本、仅适用于某些合同类型，并在供应商具有某种风险时（例如处理个人信息时）成为必需条款。平台附带一份默认手册，法务可以修改。</p>
    <h3>AI 审查</h3>
    <p>管理员在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中启用 <span class="field-label">合同 AI 审查</span>，并在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">AI 集成</span> 中设置 AI 平台。之后合同文本会发送到该平台。</p>
    <ul>
        <li><strong>审查某个版本：</strong>手册中的每项条款都会得到一个结果（符合我方立场、可接受的备选立场、不如我们的备选立场或缺失），并附其依据的引文。自上一版本以来的更改会用通俗语言解释。审查运行时，窗口会显示每个步骤和条款。</li>
        <li><strong>就此合同提问：</strong>输入问题，例如“供应商能否未经我们同意更改其价格？”。答案仅来自合同，并附引文。</li>
        <li><strong>起草修改：</strong>AI 将建议转化为确切的修改内容。您进行检查，保留的修改会成为新版本中的修订。当多个条款都有草稿时，<strong>可应用的草拟修改</strong>会将勾选的草稿一起应用到一个版本中。合同中尚没有的条款会单独成段加入。因文字已变化而无法再应用的草稿会保留在列表中：可重新起草或将其移除。</li>
    </ul>
    <p>每条引文都会与文档核对，隐藏文本从不发送，合同中试图向 AI 下达指令的文字不会被执行，而是报告给您。AI 审查不是法律意见，可能遗漏或误读条款。</p><p>您方所做的修订会标记为我方更改。您可以保留、撤回或改写这些更改。</p>
    <h3>供应商风险和“添加到文档”</h3>
    <p><span class="field-label">供应商风险</span> 卡片显示您自己的记录中关于该供应商的信息（入驻答复、安全评级、泄露警报、隐私审查），以及这些信息要求哪些保护条款。<span class="btn-label">添加到文档</span> 将缺失的保护条款以修订形式放入最新的 Word 版本。合同相对方永远看不到此卡片。要一次添加多个条款，请使用同一卡片上的<strong>一次处理多个条款</strong>：勾选条款，只需选择一次措辞，然后按下按钮。AI 审核给出的措辞会先生成草稿，供您在加入之前检查。无法放置的条款会被指名列出，不会影响其他条款。</p><p>对于法务、Cyber TPRM 和管理员，该卡片还显示供应商最近完成的 FAIR 分析：每年预期损失（用于价格与条款）、一次重大事件的成本（最坏情况，用于责任上限）以及建议的网络保险限额。合同或供应商证书低于建议值时会提示。请勿与供应商分享这些数字。</p>
    <h3>运行手册</h3>
    <p>运行手册是在适用时出现在合同页面上的检查清单。每份运行手册都可以将其缺失的条款作为修订添加，并显示签署前还需完成的事项。</p>
    <table class="doc-table">
        <tr><th>运行手册</th><th>显示条件</th><th>检查内容</th></tr>
        <tr><td><strong>CCPA</strong></td><td>供应商属于 CCPA 范围</td><td>供应商的角色、CCPA 对该角色要求的条款、问卷及其未解决的差距</td></tr>
        <tr><td><strong>抗量子加密</strong></td><td>供应商处理敏感数据</td><td>后量子加密条款，以及供应商的服务器是否接受抗量子密钥交换</td></tr>
        <tr><td><strong>自动续约定价</strong></td><td>合同自动续期</td><td>除非双方签署修订协议，否则价格保持不变，并且通知期已记录在案</td></tr>
    </table>
</div>

<div class="doc-section" id="legal-clm-word">
    <h2>在 Word 网页版中协同编辑 (SharePoint)</h2>
    <p>同事们可以在 Word 网页版中共同编辑草稿。合同相对方永远看不到 SharePoint；他们继续使用安全链接。</p>
    <h3>当已连接 Microsoft 365 时</h3>
    <ol class="steps">
        <li>在合同上打开 <span class="field-label">在 Word 网页版中编辑(SharePoint)</span>，选择版本并点击 <span class="btn-label">在 Word 网页版中编辑</span>。一份开启了修订模式的副本会放入您的 SharePoint 库。</li>
        <li>与同事一起编辑和批注。<span class="btn-label">检查更改</span> 显示最后修改者。</li>
        <li>点击 <span class="btn-label">作为新版本带回</span>。它会成为新的内部版本，并接受常规检查。在那里添加的批注在您共享之前一直为内部批注。</li>
    </ol>
    <h3>当未连接时</h3>
    <p>从同一卡片下载供 SharePoint 使用的副本，自行将其放入 SharePoint，完成后上传审阅过的副本。</p>
    <h3>连接 Microsoft 365（管理员）</h3>
    <p>打开 <span class="menu-label">CLM 设置</span> 并填写 <strong>Microsoft 365</strong> 卡片：目录 ID、应用程序 ID、证书或客户端密钥，以及 SharePoint 站点和库。该卡片列出了供您的 Microsoft 365 管理员执行的每个步骤。应用仅获得一个站点的访问权限 (Sites.Selected)。点击 <span class="btn-label">保存并测试</span>。</p>
</div>

<div class="doc-section" id="legal-contract-portal">
    <h2>与合同相对方共享合同（安全链接）</h2>
    <p>法务无需来回发送邮件附件，而是可以向合同相对方的法务团队发送一个<strong>安全链接</strong>。通过该链接，对方可以下载您选择的版本、上传回复、给您发送消息或确认同意。</p>
    <ol class="steps">
        <li>在合同上打开 <span class="field-label">与合同相对方共享</span> 卡片和 <span class="field-label">发送安全链接</span>。</li>
        <li>输入对方的电子邮件（和姓名），选择要共享的版本、链接有效天数（1 至 60，默认 14）、是否允许对方上传回复，以及一条可选消息。</li>
        <li>点击 <span class="btn-label">创建链接</span>。链接会通过电子邮件发送给对方，并显示给您以便复制。在链接有效期间，您可以通过 <span class="btn-label">显示链接</span> 再次显示它；此操作会记录在活动日志中。</li>
    </ol>
    <p><strong>合同相对方看到的内容：</strong>每次对方在新的浏览器中打开链接时，我们都会通过邮件向其发送一个 6 位验证码，因此转发出去的链接对其他人毫无用处。输入验证码后，对方可以下载共享的版本（不含内部批注）、上传 Word 或 PDF 文件、发送消息，并勾选复选框以确认同意所共享的版本。对方上传的文件会成为来自合同相对方的新版本，与您共享的版本匹配，并接受所有常规检查。创建链接时，<strong>对方在浏览器中可以</strong>决定对方能否建议更改并批注、仅批注或都不可以；之后可在卡片上更改。在对方的编辑器中，每处更改都会以修订方式记录，对方不能接受或拒绝更改，并且只能看到已共享的批注。对方可以保存私人草稿，您这边无人能看到；对方点击“发送”后，您会收到新版本。对方始终可以使用 Word。在您共享内部批注之前，批注卡片会显示确切的文本以及谁能看到它。</p>
    <p><strong>您看到的内容：</strong>卡片列出每个链接及其状态（有效、已过期、已撤回、已被取代、已锁定或合同已关闭）和打开次数，并显示对方的消息和同意记录。每当对方上传、留言或表示同意时，都会向合同的法务负责人（如无负责人，则向 Legal 组）发送邮件。</p>
    <div class="callout callout-info">
        <strong>内置保护：</strong>验证码 10 分钟后过期，每小时最多 5 个；输错 20 次验证码会锁定链接。向同一人发送新链接会替换旧链接。您可以随时撤回链接。合同一旦进入“待签署”状态即停止接收上传，合同已签署、已到期或已终止时，所有链接都会失效。
    </div>
</div>

<div class="doc-section" id="legal-nda">
    <h2>自助式 NDA <span class="new-badge">3.1.0 新功能</span></h2>
    <p>采购、Cyber TPRM 和法务可以在其他公司成为供应商之前，邀请其签订双向保密协议 (NDA)。无需供应商记录，也无需账户。管理员在<span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> &rarr; <span class="field-label">自助式 NDA</span>下启用此功能。在“合同 (CLM)”中点击<span class="btn-label">保密协议 (NDA)</span>即可打开该页面。</p>
    <h3>发布模板（法务）</h3>
    <ol class="steps">
        <li>为代表贵公司签署的人员授予<strong>签署授权人</strong>角色。</li>
        <li>添加推荐的初始文本，或添加您自己的包含所列字段的 Word 文件，例如 <code>{{their_company}}</code>。请让您的法律顾问审阅该文本。</li>
        <li>法务的另一位人员打开 Word 文件并将其发布。任何人都不能发布自己添加的模板。</li>
    </ol>
    <p>已发布的文本永不更改；如需更改，请添加新的修订版。<strong>停用</strong>会阻止新邀请，并允许进行中的邀请完成。<strong>撤回</strong>会立即停止进行中的邀请，并且不再以该文本发送任何签署。</p>
    <h3>邀请公司</h3>
    <p>输入联系人的姓名和工作邮箱，选择目的，然后创建邀请。邀请会通过邮件发送，链接只显示一次以供复制。链接有效期为 14 天，并且只能与我们通过邮件发送给联系人的代码一起使用。您可以看到自己的邀请；法务可以看到所有邀请。</p>
    <h3>对方公司的操作</h3>
    <p>对方确认代码，输入其公司的法定名称和地址，阅读协议并接受。如果由联系人代表公司签署且未作任何更改，NDA 将直接进入签署环节。接受文本并不构成签名：每位签署人都会收到单独的链接和代码。我方签署人在签署之前，须确认对方公司填写的信息。</p>
    <p>其他所有情况都会先转交法务：对方在浏览器或 Word 中所作的更改、提出的问题，或改由其他签署人签署。当审批规则涵盖 NDA 或需要最终审查时，也同样如此。已签署的 NDA 与其他合同一样，之后可以关联到供应商。</p>
    <h3>可重复使用的链接</h3>
    <p>管理员还可以在“功能”中启用<span class="field-label">可重复使用的 NDA 链接</span>。随后，法务部门在 NDA 页面创建一个链接，用于网站或邮件签名。任何公司都可以用它申请 NDA。该页面不显示任何协议或姓名。</p>
    <p>访客填写自己的姓名、工作邮箱、公司，以及其在贵公司联系人的工作邮箱，并确认我们通过邮件发送的验证码。随后，申请在 NDA 页面等待处理。法务部门可以看到所有申请；被提及的人如果可以发送 NDA，也能看到该申请。请确认您了解该公司：仅确认了电子邮件地址。<span class="btn-label">发送邀请</span>会发出普通邀请，<span class="btn-label">忽略，不发送任何内容</span>会关闭申请。新申请会通过邮件通知被提及的人或法务部门，每小时最多一次。必须启用电子邮件。每个邮箱、每个网络地址和每天的申请数量都有限制，无人确认的申请会在两天后删除，已处理的申请会在 90 天后删除。</p>
</div>

<div class="doc-section" id="employee-ndas">
    <h2>员工保密协议 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>人力资源部可以请员工在私密页面上阅读并签署保密协议。管理员在 Admin &rarr; 功能 中启用<span class="field-label">员工保密协议</span>。在有人拥有 <strong>HR</strong> 或 <strong>Employment Legal</strong> 组之前，任何人都无法使用。这些组与其他组一样在用户账号上授予。管理员和法务不会自动获得访问权限。</p>
    <p>劳动法务在员工保密协议 页面添加协议文本：自己的 Word 文件或推荐的起始文本。其中注明雇主、可使用该文本的州，以及员工可以做什么：仅提问、还可批注，或还可提出修改。由劳动法务的另一人发布。<strong>请您的劳动法律顾问针对您使用的每个州审核文本。</strong>推荐文本只是起点，不是法律意见。</p>
    <ol class="steps">
        <li>人力资源部通过电子邮件发送邀请。</li>
        <li>员工使用电子邮件验证码确认身份；如果已设置单点登录，也可以使用公司账号。这不会授予对 FairTPRM 其他部分的访问权限。</li>
        <li>员工核对姓名、职位和部门，并选择自己工作的州。单点登录会填入已知信息，即使没有发送任何信息也不会受阻。人力资源部可以看到更改内容。</li>
        <li>员工阅读协议，可以下载，并通过输入姓名签署。双方都会获得带有证书的密封 PDF。</li>
    </ol>
    <p>提问、批注或提出的修改会暂停签署，直到劳动法务答复。人力资源部能看到有未关闭事项，但看不到所写内容。文本更改后，员工需重新阅读再签署。如果没有文本适用于该州，会通知劳动法务。</p>
    <p>这些协议经过加密，不会出现在其他任何地方：合同、搜索、报告和 API 中都没有。任何人都不能从内部看到自己的协议。紧急情况下，管理员可以写明理由申请几个小时的只读访问。劳动法务会立即收到通知，每份被打开的 NDA 都会被记录。</p>
</div>

<div class="doc-section" id="legal-clm-final-review">
    <h2>签署前的最终审查</h2>
    <p><span class="field-label">最终审查</span> 卡片是最新版本在送出征得同意或签署之前的最后一次检查。它需要启用 AI 审查。它查找未处理的更改和批注、文本中遗留的占位符和起草备注、缺失或变差的手册条款，以及相互不一致的金额、日期、定义、交叉引用和当事方名称。法务也可以跳过它：打开<strong>跳过最终审查，按现状将 vN 送签</strong>，填写原因，最新版本即被锁定以供签署。修订会在干净副本中被接受。规定的审批仍然适用，原因会保留在历史记录中。</p>
    <ol class="steps">
        <li>对最新版本运行最终审查。可能需要几分钟。</li>
        <li>逐项处理退回清单。每一项都可以通过 <span class="btn-label">起草修改</span> 转为修订。</li>
        <li>上传或创建新版本并再次运行，直到卡片显示该版本已就绪。</li>
    </ol>
    <p>法务可以在 <span class="menu-label">CLM 设置</span> 中要求在进入“待签署”之前必须通过最终审查。仍可通过填写书面原因跳过该审查，原因会记入活动日志。</p>
    <h3>在浏览器中编辑</h3>
    <p>无需 Word 许可证。在版本卡片上，<span class="btn-label">在浏览器中编辑</span>会在页面上的编辑器中打开最新的 Word 版本。只有分配到该合同的人员才能使用：合同负责人、获得编辑权限的人员以及访问列表中的人员，并且仅在合同仍可修改时。另一方无法打开此页面：安全链接可以为其提供单独的编辑器（请参阅与合同相对方共享合同）。修订功能始终开启，无法关闭。<span class="btn-label">保存为新版本</span>会保留所有早期版本。在受理和起草阶段，任何能够打开该合同的采购成员也可以使用；被请求审批的采购成员在作出决定之前同样可以使用。</p>
    <p>您可以更改文本和格式，添加和解决批注，并查看另一方的修订。请在合同页面接受或拒绝修订。此处不能添加图片、链接、新表格、新列表和脚注；这些请使用 Word。如果您编辑期间有人添加了版本，保存会被拒绝，但不会丢失任何内容：选择 File &gt; Create a Copy 保留您的工作。您的批注在共享之前仅供内部查看。</p>
    <h3>时间线 &amp; 我的 CLM 任务</h3>
    <p>在合同标题下方，<strong>时间线</strong> 显示每个步骤的日期和所用时间，以及合同当前在等待谁：您团队的人员、对方或双方。如果该人员有个人资料图片，也会显示。对方永远看不到此内容。在其上方，<strong>下一步</strong> 指出当前要做的一件事并附有链接；如果需要其他人先处理，则会显示是谁。选项卡每次显示合同的一个部分，<strong>全部显示</strong> 显示整个页面。在需要选择人员的地方，输入姓名或电子邮件的一部分，然后从列表中选择。</p>
    <p>侧边栏中的 <strong>我的 CLM 任务</strong> 列出合同中等待您处理的事项：审批、签署、待审阅的回复、您负责的合同的后续步骤，以及 30 天内需要决定的续约。无需电子邮件即可使用。打开任务即可处理；工作完成后，任务会从列表中消失。管理合同的人员还会看到没有有效负责人的工作。菜单中<span class="menu-label">合同 (CLM)</span>旁的数字显示有多少合同等待您批准或审查。</p>
</div>

<div class="doc-section" id="legal-clm-approval-rules">
    <h2>审批规则和步骤 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>审批规则规定合同在签署之前必须由谁批准。它们由管理合同的人员在“合同”页面的 <span class="menu-label">CLM 设置</span> &rarr; <span class="menu-label">审批规则</span> 中维护。如果没有规则，法务在合同的 <span class="field-label">审批</span> 卡片上选择审批人，且仅在提出审批请求后才需要审批。法务还可以指名请任何人审批，例如业务负责人。没有合同角色的人只能访问该合同，在浏览器中阅读并作出决定；不能请审计员审批。其审批任务关闭后，该访问权限即结束：该人员已作出决定、请求被拒绝或撤回，或添加了更新的版本。若要让某人继续访问该合同，请在请求审批时勾选<span class="field-label">任务关闭后保留由此授予的访问权限</span>，或在访问权限卡片上点击<span class="btn-label">保留访问权限</span>。请求审批的人会收到包含结果的电子邮件。</p>
    <p>一条规则的含义是：<em>某一类型</em>（或任何类型）且价值<em>至少达到某一金额</em>（或任何金额）的合同，需要在第 1 到第 5 步中的<em>某一步</em>，由<em>一位指名的人员</em>或<em>某个组的任意一名成员</em>审批。</p>
    <ol class="steps">
        <li>在审批规则卡片的“添加规则”下，为规则填写 <span class="field-label">名称</span>，然后选择 <span class="field-label">合同类型</span>、金额（<span class="field-label">最低金额</span>）及其 <span class="field-label">币种</span>、<span class="field-label">步骤</span> 以及由谁审批（<span class="field-label">审批人</span>：个人或组）。然后点击 <span class="btn-label">添加规则</span>。</li>
        <li>当有人申请审批某个版本时，表单会列出适用的规则以及每条规则可以由谁答复。每条规则都必须指定一位审批人。</li>
        <li>步骤按顺序进行。同一步骤中的审批人会同时收到请求。只有在前一步骤完成后，后一步骤才会收到请求并可以作出决定。</li>
        <li>所有步骤都批准后，版本即可锁定以待签署。</li>
    </ol>
    <h3>规则保证什么</h3>
    <ul>
        <li><strong>规则不能跳过。</strong>如果不是每条规则都有审批人，申请会被拒绝；申请人不能为规则作答；撤回审批包也不会解除规则的要求。</li>
        <li><strong>未知价值视为超过金额。</strong>没有价值的合同，或价值的币种与规则币种不同的合同，视为需要审批。</li>
        <li><strong>审批与条款绑定。</strong>审批涵盖确切的版本以及合同的类型、价值和币种。其中任何一项发生变化时，审批包不再有效，需要重新申请审批。合同的供应商变更，或为该供应商记录了新的风险时，同样如此。</li>
        <li><strong>检查两次。</strong>在版本锁定待签署时检查规则，在发送签署时（内置电子签名、DocuSign 或 Acrobat Sign）再次检查，均以当时的合同和规则为准。</li>
        <li><strong>替代人保留原位置。</strong>接替已离开审批人的替代人接手相同的步骤和规则。</li><li><strong>可要求每条规则由不同的人答复。</strong>同时属于两个组的人可以答复两条规则。如需禁止，请在审批规则卡片上启用<span class="field-label">每条规则都需要不同的人</span>。</li>
    </ul>
    <p>添加、关闭和删除规则都会写入审计日志。</p>
</div>

<div class="doc-section" id="legal-contract-signature">
    <h2>电子签名</h2>
    <p>当合同处于<strong>待签署</strong>状态时，法务可以将锁定的版本发送给所有签署人，包括我方和合同相对方的签署人。签署人无需账户。唯一的例外是被选为签署授权人的签署人，其需要登录并用密码确认。最后一人签署后，FairTPRM 会添加完成证书、为 PDF 加盖印章，并将合同转为<strong>已签署</strong>。</p>
    <ol class="steps">
        <li>将合同移至 <span class="field-label">待签署</span>。这会锁定待签署的版本（该版本不得包含修订、批注或隐藏文本）。</li>
        <li>在 <span class="field-label">签名</span> 卡片中添加每位签署人：姓名、电子邮件，以及可选的职务、公司和所属方（我方或合同相对方）。对于我方，您可以改为选择一位<a href="#legal-clm-signing-authorities">签署授权人</a>。最多 10 位签署人。</li>
        <li>选择签署人是按所列顺序<strong>依次</strong>签署还是同时签署；请求有效天数（1 到 60，默认 30）；以及可选的消息。</li>
        <li>点击 <span class="btn-label">发送签署</span>。轮到签署的每位签署人都会收到一封包含其专属链接的邮件。这些链接也会向您显示<strong>一次</strong>，以便在邮件未送达时复制。</li>
    </ol>
    <p><strong>发送之前，</strong>应用会将待签署的 PDF 与 Word 文件的文字进行比较。仅出现在其中一方的文字（例如来自域或列表标签）会列在发送按钮上方；请核对后勾选复选框再发送。大多数合同不会显示任何列表。</p>
    <p><strong>提醒</strong>：如果本合同要求的保险缺失、额度不足或已过期，或者文本中仍有 name@company.example 之类的虚构地址，签名卡片中会显示提醒。您仍可发送。最终审查也会列出虚构地址。只有当清洁副本的文字与其来源版本完全一致时，才会被锁定。</p>
    <h3>签署人需要做什么</h3>
    <ol class="steps">
        <li><strong>确认身份：</strong>打开链接后需输入 6 位验证码，验证码会通过邮件发送给签署人。如果无法访问其邮箱，转发出去的链接毫无用处。</li>
        <li><strong>同意以电子方式签署：</strong>签署人阅读一份简短的同意告知（电子记录和电子签名、可应要求提供纸质副本、如何撤回同意），并勾选复选框。</li>
        <li><strong>打开文档：</strong>待签署的 PDF 会在新标签页中打开。签署人必须先打开文档才能签署。</li>
        <li><strong>签署：</strong>签署人输入全名（以及可选的职务），并勾选复选框，确认有意签署这份以其指纹标识的文档。签署人也可以<strong>拒绝</strong>签署并说明原因。</li>
    </ol>
    <p>所有人签署的是同一份 PDF。发送请求时会记录其 SHA-256 指纹，并由每位签署人确认，因此任何人都无法签署其他文件。</p>
    <h3>已签署副本</h3>
    <p>最后一个签名完成后，FairTPRM 会生成<strong>完成证书</strong>，列出每位签署人、其电子邮件、验证、同意、打开和签署的时间、其输入的姓名、IP 地址和浏览器，以及文档指纹。证书附在协议末尾或作为单独文档保存：默认设置位于 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中，法务可以在某份合同上另行选择。随后 PDF 会以数字签名封存：之后的任何更改都会在 PDF 阅读器的签名面板中显示为无效。签署人和法务会通过电子邮件收到已签署副本的链接，法务还可以从签名卡片下载该副本以及所发送的 PDF。</p><p>如果已登记的签署副本显示证书颁发者不在列表中，法务可在更新后重新检查证书。</p>
    <p><strong>可选的可信时间戳：</strong>管理员可以在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中设置时间戳服务器（RFC 3161）。之后，每份已签署副本还会带有该服务器提供的时间戳，从而独立于本系统证明签署时间。如果无法连接该服务器，签名仍然有效，法务可以从签名卡片重新尝试封存。</p>
    <h3>签名在文档中的位置</h3>
    <p>系统会查找并使用文档中已有的签名标签。如需自行放置字段，请在处于“待签署”状态的合同上打开 <span class="field-label">放置签名字段</span>，并为每位签署人将“签名”“姓名缩写”“姓名”“职务”“签署日期”“公司”或“电子邮件”拖到页面上。签署人 1 是签署人列表的第 1 行。任何没有字段的人员将在文档后添加的签名页上签署。</p>
    <h3>在其他地方签署</h3>
    <p>对于在纸面上或通过其他服务签署的合同，请使用签名卡片上的 <span class="field-label">记录为在别处签署</span>，并上传与交付时完全一致的已签署 PDF。系统会检查其数字签名，合同变为“已签署”，副本随供应商归档。</p>
    <h3>跟踪与更改</h3>
    <p>签名卡片显示每位签署人所处的步骤（已邀请、已打开链接、已验证、已同意、已打开文档、已签署、已拒绝、已锁定）。每当有人签署、拒绝或锁定其链接时，都会通过邮件通知法务。法务可以向签署人发送新链接（旧链接随即失效，已锁定的链接会被解锁），也可以说明原因后撤回整个请求。将合同移出“待签署”状态会自动撤回尚未结束的请求。已拒绝、已撤回或已过期的请求可以用新请求替代。</p>
    <div class="callout callout-info">
        <strong>内置保护：</strong>只有管理合同的人员可以发送、重新发送或撤回请求，即法务，以及在 Small team 访问策略下的管理员。链接仅以指纹形式存储。验证码 10 分钟后过期，每小时最多 5 个；输错 20 次验证码会锁定链接。每个步骤（发送、申请验证码、验证、同意、打开文档、签署、拒绝、撤回、完成、下载）都会记录在合同的防篡改活动日志中。
    </div>
    <div class="callout callout-warning">
        <strong>关于法律效力：</strong>这是一种简单电子签名，受美国 ESIGN Act 和 UETA 以及欧盟 eIDAS 认可。某些文档（例如某些房地产、家庭或经公证的文档，或要求使用合格电子签名的合同）不能以这种方式签署。如有疑问，请咨询您的法律顾问。
    </div>
</div>

<div class="doc-section" id="legal-clm-signing-authorities">
    <h2>签署授权人和待签署</h2>
    <p><strong>签署授权人</strong>在应用内代表您的公司签署合同，无需电子邮件链接。该组仅在 CLM 启用时存在。</p>
    <h3>设置</h3>
    <ol class="steps">
        <li>管理员在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">用户</span> 中使用 <span class="btn-label">组</span> 按钮将该人员添加到<strong>签署授权人</strong>组。</li>
        <li>法务发送合同签署时，在我方某位签署人的 <span class="field-label">签署授权人</span> 列表中选择该人员。</li>
    </ol>
    <h3>签署合同</h3>
    <ol class="steps">
        <li>您会收到一封电子邮件，侧边栏顶部的 <span class="menu-label">待签署</span> 会显示数量。打开它。</li>
        <li>首次使用时点击 <span class="btn-label">设置我的签名</span>：键入、手绘或上传图片。它以加密方式存储，并放入您签署的每份合同。</li>
        <li>点击 <span class="btn-label">查看并签署</span>，然后打开并阅读文档。打开文档之前无法签署。</li>
        <li>输入您的密码，如果使用身份验证器，还要输入验证码，然后点击 <span class="btn-label">签署合同</span>。您也可以拒绝签署。</li>
    </ol>
    <p>您只能看到分配给您的合同。多次输错密码会锁定请求；法务可以重新发送。</p>
    <p><strong>您已签署的合同</strong>列出您在应用内签署的所有合同。可在那里打开最终副本；在所有人签署之前，您看到的是您签署的文件。每次打开都会记录在合同的活动日志中。</p>
</div>

<div class="doc-section" id="legal-clm-docusign">
    <h2>DocuSign 连接器 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>锁定以待签署的版本可以通过您自己的 DocuSign 账户发送，而不使用内置电子签名。发送时使用相同的检查、相同的锁定版本和完全相同的 PDF。签署人会收到 DocuSign 自己的邮件并在那里签署。信封完成后，FairTPRM 会下载合并的 PDF（文档和完成证书），逐字节原样保存，像检查任何已签署副本一样检查它，将其归档到供应商名下，并将合同转为<strong>已签署</strong>。</p>
    <h3>连接您的 DocuSign 账户</h3>
    <p>管理员在“合同”页面的 <span class="menu-label">CLM 设置</span> &rarr; <span class="menu-label">DocuSign</span> 中进行一次性设置。您需要一个具有 API 访问权限的 DocuSign 账户；免费开发者账户足以进行试用。</p>
    <ol class="steps">
        <li><strong>创建应用。</strong>在 DocuSign 中打开 <span class="menu-label">Apps and Keys</span> 并添加一个应用。如果 DocuSign 询问集成的类型，请选择供您自己的组织使用的集成类型（显示为 <em>Private custom integration</em>），而不是合作伙伴或经销商类型。复制该应用的<strong>集成密钥</strong>。</li>
        <li><strong>添加密钥对。</strong>在该应用的 Service Integration 下生成一个 RSA 密钥对，并立即复制<strong>私钥</strong>：DocuSign 只显示一次。不需要密钥（secret key）。</li>
        <li><strong>添加重定向 URI。</strong>在该应用中，将您的 CLM 设置页面的地址（显示在 DocuSign 卡片上）添加为重定向 URI。它只用于下面的同意步骤。</li>
        <li><strong>查找用户 ID。</strong>在 Apps and Keys 页面上，复制用来发送合同的 DocuSign 用户的 <strong>User ID</strong>。</li>
        <li><strong>输入各项值。</strong>在 DocuSign 卡片上勾选 <span class="field-label">使用 DocuSign 进行签名</span>，选择 <span class="field-label">环境</span>（开发者（演示）或生产），输入 <span class="field-label">集成密钥</span>、<span class="field-label">发件人的用户 ID</span> 和 <span class="field-label">集成密钥的 RSA 私钥</span>，然后点击 <span class="btn-label">保存并测试</span>。系统会立即测试连接。</li>
        <li><strong>授予一次同意。</strong>第一次测试会回复需要同意。点击 <span class="btn-label">打开 DocuSign 同意页面</span>，以该 DocuSign 用户（或 DocuSign 管理员）身份登录并接受。您会回到 CLM 设置，该页面会再次测试连接并显示结果。</li>
    </ol>
    <p>私钥、Connect 密钥和访问令牌以加密方式存储，且不会再次显示。服务器必须能够通过 HTTPS 访问 <code>account.docusign.com</code>（生产）或 <code>account-d.docusign.com</code>（开发者）以及 <code>*.docusign.net</code>。</p>
    <h3>可选：来自 DocuSign 的状态消息 (Connect)</h3>
    <p>不启用此项时，由一个计划任务（<span class="field-label">CLM DocuSign Status</span>，每 15 分钟一次）读取每个未结信封。启用后，DocuSign 会在几秒内把签署情况告知 FairTPRM。您的 FairTPRM 地址必须可以从互联网通过 HTTPS 访问。</p>
    <ol class="steps">
        <li>在 DocuSign 中打开管理页面，然后依次进入 <span class="menu-label">Integrations</span> &rarr; <span class="menu-label">Connect</span> &rarr; <span class="menu-label">Connect Keys</span>，添加一个密钥（secret key）。请立即复制。</li>
        <li>在 DocuSign 卡片上，将其输入为 <span class="field-label">Connect HMAC 密钥</span>，并勾选 <span class="field-label">接收来自 DocuSign 的状态消息 (Connect)</span>。</li>
    </ol>
    <p>无需在 DocuSign 中进行任何 Connect 配置：每个信封都带有要通知的地址。只有当消息的 HMAC-SHA256 签名与存储的密钥匹配时才会接受该消息，重复的消息只处理一次，并且消息中的任何内容都不会被采信：它只会让 FairTPRM 从 DocuSign 读取该信封。</p>
    <h3>发送和跟踪信封</h3>
    <ol class="steps">
        <li>锁定版本以待签署并添加签署人，与内置电子签名相同。</li>
        <li>在 <span class="field-label">发送方式</span> 下选择 <strong>DocuSign</strong>，然后点击 <span class="btn-label">发送签署</span>。签名字段来自文档中的签名位置；没有签名位置的签署人会在最后一页的页脚处获得一个字段。签署人按顺序签署或同时签署，信封在您选择的天数后过期。</li>
        <li>签名卡片显示信封的状态。法务可以按需读取状态，或注明原因后作废信封。一分钟后可再次读取状态。</li>
    </ol>
    <ul>
        <li>任何信封都不会发送两次：当来自 DocuSign 的应答丢失时，会先查找该信封，然后才会再次发送任何内容。</li>
        <li>已拒绝、已作废和已过期的信封会连同原因一起关闭，合同可以再次发送。</li>
        <li>信封尚未结束期间，合同不能解除锁定、再次发送或记录为在别处签署。请先作废信封。</li>
    </ul>
    <div class="callout callout-warning">
        <strong>此版本的限制：</strong>每个信封一个 PDF，不支持嵌入式签署，不支持 DocuSign 模板。从开发者账户转到生产环境需遵循 DocuSign 自己对该应用的上线 (go-live) 审核。
    </div>
    <p>DocuSign 是 Docusign, Inc. 的商标。FairTPRM 与 Docusign, Inc. 没有关联，也未获得其认可。</p>
</div>

<div class="doc-section" id="legal-clm-acrobat-sign">
    <h2>Adobe Acrobat Sign 连接器 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>锁定的版本也可以通过您自己的 Acrobat Sign 账户发送。其工作方式与 DocuSign 连接器相同：相同的检查、相同的 PDF，已签署副本及其审计报告返回到合同中，合同变为<strong>已签署</strong>。只有发送方需要 Acrobat Sign 许可证。</p>
    <h3>连接您的账户（管理员）</h3>
    <ol class="steps">
        <li>在 Acrobat Sign 中，打开您账户的 API 应用程序，并为您自己的账户创建一个应用程序（域：Customer）。</li>
        <li>在 <span class="menu-label">CLM 设置</span> 的 <span class="field-label">Adobe Acrobat Sign</span> 卡片上，复制重定向地址并将其输入到应用程序的 OAuth 设置中。启用卡片列出的作用域，每个都使用修饰符 "self"。</li>
        <li>在卡片上输入 <span class="field-label">应用程序 ID（客户端 ID）</span> 和 <span class="field-label">客户端密钥</span>，勾选 <span class="field-label">使用 Acrobat Sign 进行合同签署</span> 并保存。</li>
        <li>点击 <span class="btn-label">连接到 Acrobat Sign</span>，以发送合同所用的用户身份登录，并允许该应用程序。</li>
    </ol>
    <div class="callout callout-info">
        <strong>登录页面报告请求无效？</strong>您的账户可能位于自己的地址上。复制您登录 Acrobat Sign 时浏览器中显示的地址，例如 <code>secure.na4.adobesign.com</code>，填入 <span class="field-label">账户登录地址（可选）</span>，保存后重新连接。
    </div>
    <h3>发送和跟踪协议</h3>
    <ol class="steps">
        <li>将版本锁定待签署，添加签署人，并在 <span class="field-label">发送方式</span> 下选择 <strong>Acrobat Sign</strong>。</li>
        <li>签署人收到 Acrobat Sign 自己的电子邮件并在那里签署。作业 <span class="field-label">CLM Acrobat Sign Status</span> 每 15 分钟读取一次状态；如果您在卡片上开启状态消息 (webhook)，则在一分钟内读取。</li>
        <li>被拒绝、已取消或已过期的协议会关闭，合同可再次发送。法务可以注明原因后取消协议。</li>
    </ol>
    <p>Adobe 和 Acrobat Sign 是 Adobe 的商标。FairTPRM 与 Adobe 无关联，未获 Adobe 认可或赞助。</p>
</div>

<div class="doc-section" id="legal-clm-execution-evidence">
    <h2>签署证据和更正 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>合同上的 <span class="field-label">签署证据</span> 卡片显示合同是如何签署的以及证明的充分程度：由内置电子签名加盖印章、签名已通过验证的已签署副本、附书面原因接受的副本，或没有记录在案的副本。法务可以在事后更正记录。已存储的文件绝不会被更改，每项操作都会连同旧值和新值写入活动日志和审计日志。</p>
    <h3>事后记录已签署副本</h3>
    <p>已签署或已到期但没有记录已签署副本的合同（在开始保存证据之前签署，或附原因标记为已签署），可以在找到 PDF 后补录。该文件会接受与任何在别处签署的副本相同的签名检查，成为有效的证据，并归档到供应商名下。合同的状态和日期不变。</p>
    <h3>更正详细信息</h3>
    <p>随在别处签署的副本一起录入的签署日期、签署人和参考编号可以更正，但需注明原因。</p>
    <h3>撤销错误的记录</h3>
    <p>当记录本身有误时（文件错误、合同错误、无权限的签名）：</p>
    <ol class="steps">
        <li>一位法务用户申请撤销并说明原因。</li>
        <li><strong>第二位</strong>法务用户予以确认。申请人不能确认自己的申请；申请也可以放弃。</li>
        <li>已签署的合同回到<strong>谈判</strong>，并解除锁定。已到期或已终止的合同保持其状态。</li>
    </ol>
    <p>该文件保留在记录中，标记为不再是已签署副本，卡片会继续显示是谁撤销了它以及原因。之后可以记录正确的副本。</p>
    <div class="callout callout-info">
        <strong>关于签名检查：</strong>系统会检查已签署的 PDF 是否带有完好的数字签名，以及签署后是否有更改。签署服务在其签名之后添加的验证数据（证书和吊销应答，如 DocuSign PDF 中的那样）不算更改。签名完好但由本服务器不认识的证书颁发机构签发时，显示为有效但不受信任。
    </div>
</div>

<div class="doc-section" id="legal-clm-renewals">
    <h2>续约、通知和通知函</h2>
    <p>合同上的 <span class="field-label">续约与通知</span> 卡片根据到期日期和通知期计算出发出通知的最后日期。</p>
    <table class="doc-table">
        <tr><th>续约类型</th><th>到达结束日期时会发生什么</th></tr>
        <tr><td><strong>固定期限</strong></td><td>合同到期</td></tr>
        <tr><td><strong>自动续约</strong></td><td>合同转入下一期限，除非已及时发出终止通知</td></tr>
        <tr><td><strong>长期有效</strong></td><td>没有结束日期；持续有效直到某一方发出通知</td></tr>
    </table>
    <h3>及时做出决定</h3>
    <ol class="steps">
        <li>打开 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">合同 (CLM)</span>，然后选择 <span class="field-label">续约</span> 选项卡。它列出截止日期在未来 120 天内的已签署合同，最早的排在前面。</li>
        <li>打开合同并记录决定：<span class="field-label">续约</span>、<span class="field-label">重新谈判</span> 或 <span class="field-label">终止</span>。只有法务可以记录“终止”。</li>
        <li>如果合同必须结束，请按下文所述发出通知并确保通知已记录。</li>
    </ol>
    <p>在通知截止日或到期日之前 120、90、60、30、14、7 和 1 天，会向负责人和请求人发送电子邮件。提醒天数以及同时通知的组在 <span class="menu-label">CLM 设置</span> &rarr; <span class="menu-label">续约提醒</span> 中设置。每日作业 <strong>CLM Renewals</strong> 发送提醒并将合同转入下一期限。</p>
    <div class="callout callout-warning">
        <strong>仅选择“终止”并不会结束自动续约的合同。</strong>只有记录了在截止日前发出的通知，合同才会结束。如果没有，合同将保持“已签署”状态并通知负责人，以便法务处理。
    </div>
    <h3>通知函</h3>
    <p>对于已签署的合同，法务可以点击 <span class="btn-label">起草通知函</span>，用于不续约、终止或重新谈判，编辑文本，然后选择发出方式：</p>
    <ul>
        <li><strong>从应用内通过电子邮件发送。</strong>函件以 PDF 形式发送，通知会连同作为证明的 PDF 一起记录。</li>
        <li><strong>自行发送，</strong>然后记录发送给谁、何时以及以何种方式发送。</li>
        <li><strong>交给采购。</strong>由他们从自己的邮箱发送并记录。</li>
    </ul>
    <h3>已发送的通知</h3>
    <p><span class="field-label">已发送的通知</span> 列表保存每份通知的日期、方式、收件人和证明，并说明是否按时。错误的记录须注明原因后作废，绝不删除。</p>
</div>

<div class="doc-section" id="legal-clm-insurance">
    <h2>保险证明 (COI)</h2>
    <p>合同上的 <span class="field-label">保险</span> 卡片将合同要求的保障与供应商的保险证明进行比较。在供应商文档选项卡中手动归档的保险证书会显示在 Cyber To-Do 和证书提醒中；其保额不会与合同进行比较。</p>
    <ol class="steps">
        <li>在卡片上打开 <span class="field-label">本合同要求的保险</span>，输入网络、一般、专业 (E&amp;O) 和伞式责任险的最低限额。不要求的项目留空。</li>
        <li>点击 <span class="btn-label">向供应商索取保险证明</span>。供应商会收到一份简短表单，上传证明并输入其限额和日期。</li>
        <li>该证明归档到供应商的文档中。卡片显示哪些已满足、缺失、过低或已过期。当 AI 平台启用时，它也会读取该证明；两者不一致时，以较低限额为准。</li>
    </ol>
    <p>以今天有效的证明为准。开始日期较晚的证明显示为同时在档。作业 <strong>COI Expiry Reminders</strong> 在旧证明到期前 30 天向供应商索取新证明，并向 <span class="menu-label">CLM 设置</span> 中设定的人员发送电子邮件。</p>
</div>

<div class="doc-section" id="legal-clm-terms">
    <h2>生效条款和相关协议 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>主协议、订单和修订协议可能对同一事项各有不同规定，例如事件必须多快上报。<span class="field-label">生效条款</span> 卡片回答在您选择的日期由哪一项约束本合同，并引用相关段落。</p>
    <ol class="steps">
        <li><strong>记录条款。</strong>法务选择条款类型（事件通知、泄露通知、数据删除、通知期、付款条款、责任上限、网络保险、可用性、审计权或适用法律），输入取值、章节和引文段落。</li>
        <li><strong>确认条款。</strong>条款只有经法务用户确认后才生效，且仅当协议已签署时。</li>
        <li><strong>记录协议之间的关系。</strong>说明本协议修订、取代、纳入、续期或适用于另一份协议。仅当此类关系作出相应说明时，一项条款才取代另一项；否则卡片显示冲突，而不是进行猜测。</li>
    </ol>
    <p>“续约与通知”下的简单上级链接（<span class="field-label">隶属于（主协议）</span>）用于导航，例如从订单跳转到其主协议。</p>
</div>

<div class="doc-section" id="legal-clm-obligations">
    <h2>签署后的义务 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>已签署的合同要求有关人员完成一些事项：每年发送审计报告、在 48 小时内通知我方事件、在合同结束后删除数据。已签署合同的“条款”选项卡上的“义务”卡片记录由谁、在何时之前完成什么，并附上来源段落。法务可手动添加义务，也可让 AI 阅读最新版本并提出所找到的义务。在法务检查、选择负责人并确认之前，均不生效。</p>
    <ul>
        <li><strong>在某一日期</strong>或<strong>定期重复</strong>（每隔若干个月）。从 31 日开始的系列在较短的月份使用当月最后一天。</li>
        <li><strong>事件发生后</strong>，例如事件发生后 48 小时。法务用编号和我方得知的时间记录该事件。如果尚无人知道时间，义务会要求填写，并且不显示到期日。时间也可以来自生效条款，因此修订会自动更改未完成工作的到期时间。</li>
        <li>小时按实际小时计算，在调整时钟时也是如此。工作日不包括周末以及“合同”&rarr;“设置”中列出的假日。</li>
    </ul>
    <p>负责人在<strong>我的 CLM 任务</strong>中找到义务并报告完成，需要时附上文件作为证明。负责人不需要访问合同：只能看到标题、日期和合同名称。对于受限合同，只能指定能够打开它的人。当负责人的账户不再有效时，由后备负责人接管；没有后备负责人时，会通知法务。</p>
    <p>由法务中未提交该证明的人员接受或拒绝证明。按时完成的工作仍算按时，即使稍后才核查。法务可在说明原因后将某个日期豁免至某一天；此后重新变为未完成。更改会关闭旧规则并启动新规则：已完成或已逾期的内容保持不变。合同结束后，只有标记为仍须履行的义务继续有效。</p>
    <p><strong>法务 &rarr; 义务</strong>列出您可以打开的所有合同的义务，并可导出 CSV。每小时运行一次的任务对每个提醒只发送一次：到期前、逾期时以及证明等待核查时。API 通过 <code>GET /contracts/{id}/obligations</code> 提供日期。</p>
</div>

<div class="doc-section" id="legal-clm-credits">
    <h2>停机的服务抵扣 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>有些合同承诺服务在每月的一定比例时间内可用，未做到时会退还部分费用。已签署合同的“条款”选项卡上的“服务抵扣”卡片记录这一承诺：可用率、抵扣档次、费用、上限、索赔期限以及来源段落。由法务添加并确认。新条款从您输入的月份起适用；已月结的月份仍适用月结时的条款。</p>
    <ul>
        <li><strong>记录停机时间。</strong>服务负责人录入每次中断的开始时间、结束时间和编号，或导入 CSV 文件。重叠的中断只计一次，同一编号也只计一次。合同排除的时间（例如已公告的维护）记录为“不计入”，并说明原因。</li>
        <li><strong>月结。</strong>一个月结束后，负责人声明该月记录完整并进行月结。此时才会计算可用率和抵扣。无人能够测量的月份按“未测量”月结，绝不会算作 100%。</li>
        <li><strong>索赔与入账。</strong>法务或采购记录索赔、对方答复和收到的金额，每项都附编号。金额入账后才算已收，任何人都不能入账超过所欠的金额。入账记录永不更改：被收回的款项和更正都单独入账。</li>
    </ul>
    <p>负责人不需要访问合同：可看到服务、目标和停机时间，但看不到金额和合同段落。只要尚未索赔或入账，就可在说明原因后重新打开已月结的月份。只能以您本人的名义进行月结和款项入账，以他人身份登录时不可以。</p>
    <p>如果合同规定多个月未达标后产生进一步权利，法务会收到一项查看任务。产品不会自行终止合同或发送索赔，也不会改变任何评分或风险数值。</p>
    <p><strong>法务 &rarr; 服务抵扣</strong>按币种列出您可以打开的所有合同中仍欠、已索赔和已收的金额，并可导出 CSV。每小时运行一次的任务对每个提醒只发送一次：待月结的月份、待索赔的抵扣，以及索赔期限的最后七天。API 通过 <code>GET /contracts/{id}/service-credits</code> 提供这些数据。</p>
</div>

<div class="doc-section" id="legal-clm-library">
    <h2>模板和已批准的条款 <span class="new-badge">3.1.0 新功能</span></h2>
    <p><strong>法务 &rarr; 模板和条款</strong>保存法务部批准的文本：整份合同的模板和单独的条款。法务部的一人将文本添加为草稿，另一人阅读后发布。已发布的文本不会再改变。新的修订版会取代它，页面会显示哪些合同使用了哪个修订版。</p>
    <ul>
        <li><strong>添加模板。</strong>为一种合同类型上传干净的 Word 文件，并在需要填写的地方将字段写成 <code>{{name}}</code>。双方公司名称、标题、日期和金额来自合同记录。其他字段都会询问，在文本仍为草稿时，法务部可以修改其标签。</li>
        <li><strong>从模板开始合同。</strong>对于处于接收或起草阶段且尚无版本的合同，请在版本卡片上选择"从模板开始"，填写字段并阅读完成的文本。只有您阅读过的文本会保存为版本 1。</li>
        <li><strong>添加已批准的条款。</strong>合同有了 Word 版本后，"添加已批准的条款"会将条款逐字加入，并在新版本中显示为修订。请填写它应位于哪个段落编号之后，或留空以将其放在签名之前。</li>
    </ul>
    <p>凡是可以向合同添加版本的人，都可以使用适用于该类型的已发布文本。之后可以像修改其他文本一样修改它，因此每份合同仍需经过正常的审查和审批。活动日志会记录文本及其修订版。</p>
    <p>法务部可以停用文本，使任何人都不能再选择它；如果本不应使用，也可以注明原因后撤回。已包含它的合同保持不变：请打开文本下方的合同列表并逐一检查。</p>
</div>

<div class="doc-section" id="legal-clm-term-search">
    <h2>按条款搜索合同 <span class="new-badge">3.1.0 新功能</span></h2>
    <p><strong>法务 &rarr; 按条款搜索</strong> 可一次回答有关所有已签署合同的问题，例如谁必须在 48 小时内向我们通知安全事件。先选择条款，再选择条件（例如"最多 48"）以及负责方。搜索使用法务在合同页面上记录并确认的条款。它不读取文档，也不搜索义务。</p>
    <ul>
        <li><strong>符合。</strong>当前适用于该合同的条款符合搜索。没有自身条款的订单以其主协议作答，修订协议取代其所修改的内容，与生效条款卡片完全一致。</li>
        <li><strong>需人工核对。</strong>记录无法给出答案：有不同的表述且没有说明以哪一个为准、有您无法打开的受限协议、金额使用其他货币，或没有指明负责方。</li>
        <li><strong>没有已确认的条款。</strong>记录中没有已确认的内容。请把此列表视为待办工作，而不是"没有"。</li>
    </ul>
    <p>搜索涵盖有效合同。勾选复选框可包括已结束的合同。您只能看到自己有权打开的合同。"CSV" 导出当前列表，包括引用的段落及其位置，导出操作会写入审计日志。</p>
</div>

<div class="doc-section" id="legal-clm-access">
    <h2>合同访问策略 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>由一项策略决定谁可以阅读、审查和管理合同。每个页面、列表、文件下载、仪表板数字、电子邮件和 API 调用都查询同一项策略，因此一个人绝不会在一处看到自己在另一处被拒绝访问的内容。请在“合同”页面的 <span class="menu-label">CLM 设置</span> &rarr; <span class="menu-label">访问策略</span> 中设置。</p>
    <table class="doc-table">
        <tr><th>设置</th><th>谁可以做什么</th></tr>
        <tr><td><strong>Small team</strong>（默认）</td><td>管理员和 Legal 管理合同。Cyber TPRM 可阅读和评论。Procurement 处理受理和起草，其余内容只能阅读。</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>职责分离。只有 Legal 管理合同。Cyber TPRM 阅读和评论。Procurement 处理受理和起草。审计人员阅读。管理员账户本身没有合同访问权限。只有在审批包获得批准之后，版本才能锁定以待签署。</td></tr>
    </table>
    <p>在您更改设置之前，页面会显示这一更改对每个人意味着什么。<strong>收紧</strong>策略立即生效。<strong>放宽</strong>策略只是提议：在 Legal 组的第二个人确认后才生效。每次锁定版本以待签署时，当时有效的策略修订号都会写入活动日志。</p>
    <h3>受限合同</h3>
    <p>可以将合同限制为仅其法务负责人和一份指名的访问列表可以访问，并注明原因。对其他所有人，该合同在各处都不显示：列表、计数、续约视图、关联协议、仪表板、名称建议、续约和保险邮件、文件下载以及 API（API 令牌永远无法访问受限合同）。打开其地址只会显示一条不透露任何名称的提示。</p>
    <ul>
        <li>审批人、代理人以及被交付通知函的人员会自动添加到访问列表。</li>
        <li>管理该合同的最后一人不能从列表中移除。</li>
        <li>可以添加没有合同角色的人员，使其只能阅读一份合同。</li>
        <li>已签署的受限合同会在供应商的<strong>文档</strong>选项卡上留下一行，显示其类型和日期：没有名称，也没有文件。这样同事知道它存在，并可以申请阅读。</li>
    </ul>
    <h3>临时读取权限</h3>
    <p>有两种方式让某一个人阅读某一份合同直至某个日期，最长不超过 30 天：</p>
    <ul>
        <li><strong>申请获得：</strong>在供应商的<strong>文档</strong>选项卡上，用户点击受限合同所在行并写明需要它的原因。法务负责人和访问列表会收到电子邮件，并在合同的 <span class="field-label">访问权限</span> 卡片上授予或拒绝访问。</li>
        <li><strong>主动授予：</strong>法务、采购或管理员打开自己本身可阅读的合同的 <span class="field-label">访问权限</span> 卡片，选择人员、结束日期和原因，然后点击 <span class="btn-label">授予读取权限</span>。</li>
    </ul>
    <p>该人员可以阅读和下载，但不能更改任何内容。此访问权限不能转授。它会自行结束，或通过 <span class="btn-label">立即结束</span> 提前结束。</p>
    <h3>例外访问</h3>
    <p>只有超级管理员才能打开自己无权查看的合同，并且必须提供书面原因。管理员以其他用户身份操作时，此功能不可用。这种访问：</p>
    <ul>
        <li>在设定的小时数后自行结束（默认 4 小时；1 至 24 小时，在“访问策略”卡片上设置）；</li>
        <li>会写入合同的活动日志和审计日志；</li>
        <li>会通过电子邮件报告给法务负责人和访问列表；</li>
        <li>会一直保留在审查列表上，直到第二人完成审查；</li>
        <li>对于角色不管理合同的人员，仅授予阅读权限。</li>
    </ul>
    <div class="callout callout-info">
        <strong>须知：</strong>仪表板为每类受众分别保存缓存数字，因此任何计数都不会透露受限合同的存在。
    </div>
</div>

<div class="doc-section" id="legal-clm-account-changes">
    <h2>账户变更时的合同职责 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>当账户被停用或删除（通过 SCIM、由管理员或由计划操作），或者失去某项职责所需的角色时，FairTPRM 会处理该人员的合同职责。每日检查会发现在其他任何地方所做的更改。<strong>不会自动重新分配任何内容：</strong>由法务人员决定谁来接手。</p>
    <table class="doc-table">
        <tr><th>该人员原为</th><th>会发生什么</th></tr>
        <tr><td>有待处理审批的审批人</td><td>该审批被释放。审批包保持打开，在法务指定替代人或撤回审批包之前，合同不能锁定以待签署。已作出的决定保留在记录中，替代人可以看到。</td></tr>
        <tr><td>未结合同的法务负责人或采购负责人</td><td>合同进入合同列表上的队列。法务在合同页面上指定继任者。</td></tr>
        <tr><td>仍需完成应用内签名的签署人</td><td>该签名进入同一队列。系统绝不会替换签署人。</td></tr>
        <tr><td>持有编辑权限、访问列表条目、通知函或已提议的策略更改</td><td>这些都会被收回。</td></tr>
    </table>
    <p>身份提供商经常多次报告同一更改：重复的报告不会创建第二个任务。重新激活账户不会恢复任何内容；职责由人员重新分配。每个步骤都会写入合同的活动日志和审计日志，管理合同的人员每次更改会收到一封邮件。</p>
</div>

<div class="doc-section" id="legal-clm-import">
    <h2>导入已签署合同 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>一次性将在其他地方签署的合同导入 CLM。管理合同的人员可以执行导入。</p>
    <ol class="steps">
        <li>在“合同”页面上点击 <span class="menu-label">导入已签署合同</span>，然后点击 <span class="btn-label">下载模板 (ZIP)</span>。其中包含一个示例 <code>contracts.csv</code>、一个解释每一列的 README，以及两个示例 PDF。</li>
        <li>填写 <code>contracts.csv</code>，添加您的 PDF 文件，然后上传 ZIP。当 CSV 的文件列包含 https 链接时，也可以只上传 CSV。</li>
        <li>点击 <span class="btn-label">检查文件</span>。预览会显示每一行及其匹配到的供应商、其数字签名的检查结果，以及任何需要修正的内容。此时尚未创建任何内容。当 AI 平台启用时，<span class="btn-label">Auto Attribution</span> 可以为没有匹配的行建议供应商。</li>
        <li>勾选确认框并导入就绪的行。导入在后台运行。</li>
        <li>导入的合同以<strong>未激活</strong>状态进入：只有您和管理员能看到它们。请检查它们，然后激活要保留的合同。在此之前，您可以立即删除它们。</li>
    </ol>
    <p>每份合同都必须有开始日期和结束日期；只有 evergreen 合同没有结束日期。日期可以用多种方式书写，例如 2027-01-31、1/31/2027 或 Jan 31, 2027。对于 3/4/2027 这样的日期，请在上传时选择月在前还是日在前。其他内容同样不会猜测：当币种、续约类型、状态、访问权限或签署日期缺失时，预览会向您询问，该行会等到您回答为止。</p>
    <p>再次导入同一文件时，会跳过所有已存在的合同。</p>
</div>

<div class="doc-section" id="legal-clm-delete">
    <h2>删除合同 <span class="new-badge">3.1.0 新功能</span></h2>
    <p>删除会移除合同及其文件、版本、批注和历史记录，且无法撤销。因此删除已激活的合同需要两个人：</p>
    <ul>
        <li>当法务提出请求时，由管理员决定。</li>
        <li>当管理员提出请求时，由合同的法务负责人或法务中的某人决定。</li>
        <li>超级管理员可以在注明原因后单独删除合同。</li>
    </ul>
    <p>请求需要注明原因，若 14 天内未作决定则终止。第二人可以附备注予以驳回，提出请求的人可以撤回请求。其下还有其他合同的合同，须先移走或移除那些合同后才能删除。系统会保留永久删除记录，已签署副本仍保留在供应商的文档中。</p>
    <p><strong>法律保留：</strong>在合同页面上，管理合同的人可以填写事项和原因来设置保留。合同处于保留期间，任何人都不能删除该合同、供应商文档中的已签署副本或该供应商，超级管理员也不例外。由另一人（法务人员或管理员）注明原因后解除保留。解除保留的人不能是删除合同的人。因多个事项被保留的合同，在所有保留解除之前始终受到保护。如果处于保留的合同被设为受限，其副本会照常从供应商文档中移出；已签署副本仍随合同保留。处于保留的合同不能更改供应商。</p>
</div>

<div class="doc-section" id="legal-clm-settings">
    <h2>CLM 设置一览</h2>
    <p>打开 <span class="menu-label">TPRM 模块</span> &rarr; <span class="menu-label">法务</span> &rarr; <span class="menu-label">合同 (CLM)</span> &rarr; <span class="menu-label">CLM 设置</span>，或 <span class="menu-label">管理</span> &rarr; <span class="menu-label">CLM 设置</span>。模块本身的开关、AI 审查、证书和时间戳服务器位于 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中。</p>
    <table class="doc-table">
        <tr><th>卡片</th><th>控制内容</th></tr>
        <tr><td><strong>访问策略</strong></td><td>谁阅读、审查和管理合同。请参阅<a href="#legal-clm-access">合同访问策略</a></td></tr>
        <tr><td><strong>审批规则</strong></td><td>按合同类型和金额规定必须由谁批准。请参阅<a href="#legal-clm-approval-rules">审批规则和步骤</a></td></tr>
        <tr><td><strong>续约提醒</strong></td><td>何时发送提醒、还通知谁，以及默认续约期限</td></tr>
        <tr><td><strong>保险证明邮件</strong></td><td>供应商的证明即将到期时向谁发送电子邮件</td></tr>
        <tr><td><strong>最终审查</strong></td><td>进入“待签署”之前是否需要通过最终审查</td></tr>
        <tr><td><strong>Microsoft 365</strong></td><td>Word 网页版的连接。请参阅<a href="#legal-clm-word">在 Word 网页版中协同编辑</a></td></tr>
        <tr><td><strong>DocuSign</strong></td><td>请参阅 <a href="#legal-clm-docusign">DocuSign 连接器</a></td></tr>
        <tr><td><strong>Adobe Acrobat Sign</strong></td><td>请参阅 <a href="#legal-clm-acrobat-sign">Adobe Acrobat Sign 连接器</a></td></tr>
    </table>
</div>


<!-- ================================================================
     ADMIN PORTAL
     ================================================================ -->
<div class="doc-section" id="admin-pages">
    <h2>在管理门户中查找内容</h2>
    <p>点击侧边栏中的 <span class="menu-label">管理</span>，或顶部栏中的 <span class="btn-label">管理</span>。页面打开到 <span class="menu-label">全部设置</span>，其中所有设置页面按区域分组。每个页面顶部的路径行（设置 &rsaquo; 区域 &rsaquo; 页面）显示您所在的位置。在本指南中，<span class="menu-label">管理</span> &rarr; <span class="menu-label">电子邮件设置</span> 表示：打开“管理”，然后打开“电子邮件设置”。</p>
    <table class="doc-table">
        <tr><th>区域</th><th>页面</th></tr>
        <tr><td><strong>平台</strong></td><td><strong>常规</strong>（名称、品牌设置、语言、时区、登录限制）、<strong>功能</strong>（CCPA 和 CLM 开关）、<strong>电子邮件设置</strong>、<strong>调度器</strong>（自动化作业）、<strong>锁定</strong>（Web 防火墙和速率限制）、<strong>数据库备份</strong> *、<strong>SQL 更新</strong>、<strong>活动日志</strong>、<strong>版本</strong></td></tr>
        <tr><td><strong>身份与访问</strong></td><td><strong>用户</strong>、<strong>ACL 群组</strong>、<strong>已离职用户</strong>、<strong>SAML SSO</strong> *、<strong>RESTful API</strong>（API 令牌和文档）、<strong>嵌入令牌</strong></td></tr>
        <tr><td><strong>供应商风险</strong></td><td><strong>工作流规则</strong>、<strong>模板生成器</strong>、<strong>字段参考</strong>、<strong>风险评分</strong>、<strong>FAIR 默认值</strong>（泄露成本和损失上限）</td></tr>
        <tr><td><strong>监控与集成</strong></td><td><strong>SRS</strong>（评级来源）、<strong>Shadow SaaS</strong>（Grip、Hero、Zscaler）、<strong>AI 集成</strong>、<strong>open-ctem</strong></td></tr>
        <tr><td><strong>法务</strong></td><td><strong>CLM 设置</strong></td></tr>
    </table>
    <p>* 仅限超级管理员。不是管理员的网络 TPRM 用户可以打开工作流规则、模板生成器和字段参考。</p>
</div>

<div class="doc-section" id="admin-general">
    <h2>管理门户：常规设置</h2>
    <p><span class="menu-label">管理</span> &rarr; <span class="menu-label">常规</span> 包含公司名称、平台地址、会话超时、账户锁定前允许的登录失败次数、活动日志保留时长、时区、<a href="#language">语言</a>和<a href="#admin-branding">品牌设置</a>。点击 <span class="btn-label">保存配置</span> 应用更改。会话超时（5 分钟至 24 小时）、登录失败次数（1 至 50）和锁定时间（1 分钟至 24 小时）按保存的值执行。</p><p>在<span class="menu-label">用户</span>中，因登录失败而锁定的账户会显示锁定截止时间。您可以立即解锁；设置新密码也会解除锁定。只有超级管理员才能解锁管理员账户。</p><p>在 <span class="menu-label">Lockdown</span> 中，扫描器拦截、速率限制和受信任地址是相互独立的设置，页面会显示当前生效的防火墙规则。防火墙开启时也可以保存电子邮件模板。</p><p>在 <span class="menu-label">Scheduler</span> 中，<strong>Certificate Expiry Reminders</strong> 任务在您开启之前保持关闭。您可以在任务列表下方选择收件人：所有活跃的 Cyber TPRM 用户、电子邮件地址列表，或两者皆选。</p><p>Scheduler 中的 <strong>Public Registries</strong> 任务在您开启之前保持关闭。它每天下载一次 FedRAMP Marketplace 公开列表，不会发送任何供应商数据。随后供应商的<span class="menu-label">文档</span>选项卡会提示可能匹配的条目。只有 Cyber TPRM 和管理员可以确认或否决。条目不会改变任何评分，也不等于存档证书。</p>
</div>

<div class="doc-section" id="admin-branding">
    <h2>品牌与主题</h2>
    <p>自定义平台外观：上传页眉和页脚徽标及网站图标，设置页眉、页脚、按钮和导航栏的颜色以及导航栏宽度。向下滚动到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">常规</span> 的品牌设置部分。每个用户仍可为自己选择浅色或深色，请参阅<a href="#dashboard-modules">您的个人资料</a>。</p>
</div>

<div class="doc-section" id="admin-super-admin">
    <h2>超级管理员层级</h2>
    <p>FairTPRM 有两个层级的管理员账户：<strong>超级管理员</strong>和<strong>管理员</strong>。</p>
    <table class="doc-table">
        <tr><th>层级</th><th>如何识别</th></tr>
        <tr><td><strong>超级管理员</strong></td><td>账户带有 <span class="field-label">超级管理员</span> 标记，显示在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">用户</span> 中</td></tr>
        <tr><td><strong>管理员</strong></td><td>账户是管理员或属于内置的管理员组，但没有超级管理员标记</td></tr>
    </table>
    <h3>只有超级管理员可以做的事</h3>
    <ul>
        <li>创建、编辑、停用或移除管理员账户，以及将人员添加到管理员组</li>
        <li>创建和更改 ACL 群组</li>
        <li>打开 <span class="menu-label">管理</span> &rarr; <span class="menu-label">数据库备份</span> 和 <span class="menu-label">管理</span> &rarr; <span class="menu-label">SAML SSO</span></li>
        <li>对受限合同进行例外访问，或单独删除合同</li>
    </ul>
    <p>这可以防止普通管理员创建更多管理员或提升自身权限。</p>
    <div class="callout callout-warning">
        <strong>恢复：</strong>安装时创建的第一个账户是超级管理员。请至少保留两个此类账户。如果单点登录失败，可通过<a href="#admin-saml">应急本地登录</a>重新进入系统。
    </div>
</div>

<div class="doc-section" id="admin-users">
    <h2>用户管理</h2>
    <p>管理用户账户和群组分配。导航至 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span>。</p>

    <h3>将用户分配到 ACL 群组</h3>
    <ol class="steps">
        <li>导航至 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span>。</li>
        <li>在列表中找到该用户。</li>
        <li>点击用户名旁边的 <span class="btn-label">Groups</span> 按钮。</li>
        <li>将出现一个模态框，显示所有可用群组及复选框。勾选您要分配的群组（例如 <strong>Cyber GRC</strong>、<strong>Administrator</strong>）。</li>
        <li>点击 <span class="btn-label">保存分配</span>。</li>
    </ol>
    <p>除了分配随附的组之外，超级管理员还可以构建带自定义权限集的组，请参阅 <a href="#admin-acl-groups">ACL 群组和自定义访问控制</a>。</p>

    <h3>当有人离职时：已离职用户</h3>
    <p>停用账户只是阻止该人员登录。移除账户（在此处移除，或由您的身份提供商通过 SCIM 移除）会永久终止所有访问权限，但其姓名仍保留在其做过的所有事项上。其原先负责的事项（例如供应商、任务和控制措施）将变为未分配：</p>
    <ol class="steps">
        <li>转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">已离职用户</span>，点击该人员旁的 <span class="btn-label">打开</span>。</li>
        <li>选择部分或全部记录，选择一位可以接手这些记录的人员，然后点击 <span class="btn-label">重新分配所选项</span>。无人需要的记录可以附备注关闭。</li>
        <li>合同职责则转给法务，请参阅<a href="#legal-clm-account-changes">账户变更时的合同职责</a>。</li>
    </ol>
</div>

<div class="doc-section" id="admin-acl-groups">
    <h2>ACL 群组与自定义访问控制</h2>
    <p>平台附带内置组：管理员、网络 TPRM、采购、利益相关者、审计员、Cyber GRC、GRC Contributors、法务、态势管理（与 Grip 一起使用）和签署授权人（与 CLM 一起使用）。<strong>超级管理员</strong>还可以创建自己的组，并精确调整每个组能做什么。打开 <span class="menu-label">管理</span> &rarr; <span class="menu-label">ACL 群组</span>。任何管理员都可以查看此页面；只有超级管理员能看到创建、编辑和权限控件。</p>

    <h3>随附的群组受到保护</h3>
    <p>内置组标记为<strong>系统</strong>。它们不能被删除或重命名，其权限为只读：您可以打开 <span class="btn-label">查看权限</span> 了解它们究竟授予了什么，但不能更改。这样可使大家依赖的默认设置保持稳定。</p>

    <h3>创建自定义群组</h3>
    <ol class="steps">
        <li>点击 <span class="btn-label">+ Create Group</span>。</li>
        <li>输入 <span class="field-label">Group Name (machine)</span>（小写字母、数字、下划线——创建后即固定）、一个友好的 <span class="field-label">Display Name</span> 和一个 <span class="field-label">Description</span>。</li>
        <li>可以选择使用 <span class="field-label">从以下组复制权限</span> 来<strong>克隆</strong>现有组（包括系统组）作为起点，然后进行调整。如果想从零开始构建，请保留 <em>从无权限开始</em>。</li>
        <li>点击 <span class="btn-label">Create Group</span>。</li>
    </ol>

    <h3>调整权限矩阵</h3>
    <p>打开某个自定义群组的 <span class="btn-label">Permissions</span>。权限按模块分组（Vendor Onboarding、FAIR Analysis、Assessments、Security Rating (SRS)、Annual Reviews、GRC、Posture Management (Grip) 和 Api）。每项权限都被标记为 <strong>Read</strong> 或 <strong>Read/Write</strong>，且每个模块都有三个一键预设：</p>
    <ul>
        <li><span class="btn-label">Read</span> &mdash; 仅授予该模块的查看/列表/导出权限。</li>
        <li><span class="btn-label">Read &amp; Write</span> &mdash; 授予所有权限（查看<em>和</em>更改）。</li>
        <li><span class="btn-label">None</span> &mdash; 清除该模块的权限。</li>
    </ul>
    <p>完成后点击 <span class="btn-label">Save Permissions</span>。授予 <strong>Read</strong> 绝不意味着写入权限——更改内容的能力始终是一项独立的、明确的授予。所有群组更改都会被审计记录。</p>
</div>

<div class="doc-section" id="admin-templates">
    <h2>评估模板构建器</h2>
    <p><strong>模板生成器</strong>（<span class="menu-label">管理</span> &rarr; <span class="menu-label">模板生成器</span>）是管理员和网络 TPRM 用户设计评估和引入问卷的地方。使用 <span class="btn-label">+ 添加章节</span> 和 <span class="btn-label">+ 添加问题</span> 构建模板。</p>

    <h3>谁可以发送模板，以及差距规则</h3>
    <p><span class="field-label">谁可以发送此评估</span> 将模板限制给所选的组；管理员和网络 TPRM 始终可以发送。CCPA 问卷利用此功能让法务可以将其发送给任何供应商。问题还可以带有差距规则：当答复不是合规答复时，审查人员会看到它被列为差距，并附严重程度和指导。答复者永远看不到差距规则。</p>

    <h3>问题类型与字段映射</h3>
    <p>问题的 <span class="field-label">Question Type</span> 现在除了熟悉的文本、下拉和单选类型外，还包括 <strong>Phone</strong>、<strong>VAT Number</strong>、<strong>Checkboxes</strong> 和 <strong>Button Group (Multi)</strong>（每种类型采集的内容请参阅 <a href="#custom-onboarding">自定义入驻字段</a>）。问题的 <span class="field-label">Field Name</span> 会将其答案映射到某个供应商字段；选择内置字段，或您在 <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span> 下注册的自定义字段。</p>

    <h3>证书上传说明</h3>
    <p>在模板上，您可以填写 <span class="field-label">Certificate Upload Instructions</span>——即在 <em>&ldquo;Do you have a Certificate?&rdquo;</em> 提示中显示给供应商的文本。这让模板可以邀请任何证书（SOC 2 Type 2、ISO 27001 等），而不仅仅是 ISO 27001。如果留空，则显示通用消息。</p>

    <h3>入驻模板上的基于角色的可见性</h3>
    <p>对于<strong>入驻</strong>模板，自定义章节和问题带有 <span class="field-label">Visible to Roles</span> 和 <span class="field-label">Visible and Editable Roles</span> 控制项，因此您可以决定谁能查看和编辑每个自定义字段。请参阅 <a href="#custom-onboarding">自定义入驻字段与自定义数据标签页</a>。</p>

    <h3>已停用的模板默认隐藏</h3>
    <p>模板列表仅显示<strong>活跃</strong>模板。如果有任何模板被停用，<span class="btn-label">Show Deactivated (N)</span> 按钮会显示它们（并切换回 <span class="btn-label">Hide Deactivated (N)</span>），使长期运行的租户列表专注于实际使用中的模板，同时又不失去对已停用模板的访问权限。</p>
</div>

<div class="doc-section" id="admin-risk-scoring">
    <h2>风险评分与成熟度配置</h2>
    <p>转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">风险评分</span>，自定义风险在风险登记册、其热图以及所有风险表单中的显示和评分方式。更改立即生效；无需重启。</p>

    <h3>风险级别</h3>
    <p>平台使用四个风险级别：<strong>Critical</strong>（严重）、<strong>High</strong>（高）、<strong>Medium</strong>（中）和 <strong>Low</strong>（低）。每个级别可更改三项内容：</p>
    <ul>
        <li><strong>显示标签</strong> -- 在徽章、报告和风险登记册中显示的名称（例如，将"Critical"改为"Very High"以匹配您的 ISMS）。</li>
        <li><strong>评分阈值</strong> -- 风险归入该级别所需的最低评分（1&ndash;25）。阈值必须保持顺序：严重 &gt; 高 &gt; 中。平台会自动强制执行此规则。</li>
        <li><strong>颜色</strong> -- 使用拾色器或直接输入十六进制代码。实时预览徽章会随您的输入更新，让您在保存前看到效果。</li>
    </ul>
    <p>点击 <span class="btn-label">保存设置</span> 应用更改。点击 <span class="btn-label">重置为默认值</span> 恢复所有原始值。</p>

    <div class="callout callout-info">
        <strong>默认阈值：</strong>严重 &ge;20，高 &ge;12，中 &ge;6，低 &lt;6。底层评分公式（可能性 &times; 影响，1&ndash;25）不变。
    </div>

    <h3>可能性与后果级别名称</h3>
    <p>风险登记册使用 5&times;5 矩阵。您可以重命名所有五个可能性级别（默认：Rare / Unlikely / Possible / Likely / Almost Certain）和所有五个后果级别（默认：Insignificant / Minor / Moderate / Major / Catastrophic），以匹配您组织认可的术语。这些仅是显示标签，底层数值和评分公式不变。</p>

    <h3>风险类别名称</h3>
    <p>七个风险类别标签（Strategic、Operational、Financial、Compliance、Reputational、Technology、Third Party）也可以重命名，以匹配您的内部语言。</p>

    <h3>可配置的成熟度模型（SSE-CMM / CMMI）</h3>
    <p>在“风险评分”页面向下滚动到<strong>成熟度模型</strong>部分。默认情况下，平台使用内置的 4 级成熟度量表（初始 / 发展中 / 已定义 / 已管理）。此功能让您可以切换为 5 级量表，或重命名各级别以匹配 CMMI 或 SSE-CMM，而无需更改其他任何内容。</p>

    <h4>启用自定义模型</h4>
    <ol class="steps">
        <li>勾选 <span class="field-label">Enable custom maturity model</span>。配置字段将显示在切换开关下方。</li>
        <li>在 <span class="field-label">Number of Maturity Levels</span> 下，选择 <strong>4 级</strong>（默认）或 <strong>5 级</strong>（CMMI / SSE-CMM）。</li>
        <li>在每个级别字段中输入您自己的标签。您也可以点击以下预设按钮之一：
            <ul>
                <li><span class="btn-label">Apply SSE-CMM (5 levels)</span> -- 填入 Performed Informally / Planned and Tracked / Well Defined / Quantitatively Controlled / Continuously Improving。</li>
                <li><span class="btn-label">Reset to Default (4 levels)</span> -- 填入原始的 Initial / Developing / Defined / Managed 标签。</li>
            </ul>
        </li>
        <li>点击 <span class="btn-label">Save Maturity Settings</span>。</li>
    </ol>

    <h4>配置量表的显示位置</h4>
    <p>保存后，配置的量表将在所有显示成熟度的地方生效：</p>
    <ul>
        <li><strong>评估问卷</strong> -- 成熟度选择器在按钮和工具提示中显示您的标签名称。</li>
        <li><strong>CSF 成熟度评分仪表盘</strong> -- 总体评分和领域评分按照您配置的最高值（4.0 或 5.0）报告。</li>
        <li><strong>框架页面</strong> -- 每个框架的平均成熟度显示为"X.XX / 4.00"或"X.XX / 5.00"。</li>
        <li><strong>评估 PDF 报告</strong> -- 层级框、层级标签和条形宽度均使用您配置的级别和标签。</li>
    </ul>

    <div class="callout callout-warning">
        <strong>关闭该功能</strong>将在所有地方恢复默认的 4 级行为。已存储的历史评估数据（成熟度评级 1&ndash;4）不会更改——现有答案将简单地映射回默认标签。
    </div>
</div>

<div class="doc-section" id="workflow-rules">
    <h2>工作流规则</h2>
    <p>工作流规则为您创建后续评估。转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">工作流规则</span>。管理员和网络 TPRM 用户可以管理这些规则。</p>

    <h3>规则的工作方式</h3>
    <p>每条规则由三部分组成：</p>
    <ul>
        <li><strong>触发方式：</strong>供应商的引入获批，或所选评估模板已完成。</li>
        <li><strong>条件：</strong>始终，或仅当某个问题等于某个值时。例如：供应商回答其产品使用 AI。</li>
        <li><strong>操作：</strong>创建一个或多个评估，并通过电子邮件发送给 <span class="field-label">供应商联系人</span>、<span class="field-label">利益相关者</span> 或 <span class="field-label">评估创建者</span>。</li>
    </ul>

    <h3>规则链</h3>
    <p>当由规则创建的评估完成时，该模板的规则会接着运行，因此您可以构建规则链。循环保护会阻止会无限相互触发的规则。</p>

    <h3>创建规则</h3>
    <ol class="steps">
        <li>点击 <span class="btn-label">+ 创建规则</span> 并输入 <span class="field-label">规则名称</span>。</li>
        <li>选择触发方式。</li>
        <li>选择条件：始终，或某个问题及其必须等于的值。</li>
        <li>勾选要创建的评估，并选择接收者。</li>
        <li>点击 <span class="btn-label">创建规则</span>。之后可以停用、编辑或删除规则。</li>
    </ol>

    <div class="callout callout-info">
        <strong>每次批准都计入。</strong>无论供应商是在其自身页面上获批，还是在供应商列表上批量获批，规则都会运行。
    </div>
</div>

<div class="doc-section" id="admin-ai-costs">
    <h2>AI 使用与成本限制</h2>
    <p>转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">AI 集成</span> 管理 AI 平台设置并监控支出。</p>
    <h3>用量和费率</h3>
    <p><strong>AI 用量、成本和每月限额</strong>卡片按功能显示本月的 AI 用量及其成本，并给出到月底的预测。对于每个平台，您可以输入提供商的费率：每 <strong>100 万</strong>输入和输出令牌的美元价格，以及每 1,000 次网络搜索的价格。<span class="field-label">成本估算</span> 按每个平台为本月用量计价，便于您在切换前进行比较。</p>
    <h3>每月限额</h3>
    <p>以美元或令牌数设置 <span class="field-label">每月 AI 限额</span>，或保持不限。当用量达到限额时，所有 AI 功能停止，直到下个月的第一天。<span class="field-label">警告阈值（限额的 %）</span> 会提前显示警告，您可以在该点暂停后台作业（例如供应商隐私审查），将剩余额度留给人员使用。点击 <span class="btn-label">保存费率和限额</span>。</p>
    <div class="callout callout-info">
        <strong>隐私提示：</strong>评估答复、供应商数据，以及在合同 AI 审查启用时的合同文本，会发送到您配置的 AI 平台。请核查您与该提供商的协议。
    </div>
</div>

<div class="doc-section" id="admin-email">
    <h2>邮件配置</h2>
    <p>转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">电子邮件设置</span>。电子邮件通过 <strong>Microsoft 365（Graph API）</strong>或 <strong>SMTP</strong> 服务器发送（主机、端口、用户名、密码、加密方式和发件人地址）。点击 <span class="btn-label">保存邮件设置</span>，然后发送测试邮件。其他选项卡包含邮件措辞以及采购更新、泄露警报和 Shadow SaaS 的设置。</p>
</div>

<div class="doc-section" id="admin-saml">
    <h2>SAML / SSO</h2>
    <p><strong>只有超级管理员可以打开此页面。</strong></p>
    <p>使用 SAML 2.0 配置单点登录。转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">SAML SSO</span>。这使用户可以使用您组织的身份提供商（Okta、Microsoft Entra ID 等）登录。</p>
    <ol class="steps">
        <li>勾选 <span class="field-label">Enable SAML 2.0</span>。</li>
        <li>填写每个必填的身份提供商字段（<span class="field-label">IdP 实体 ID</span>、<span class="field-label">IdP 单点登录 URL</span>、<span class="field-label">IdP X.509 证书</span>）和服务提供商字段（<span class="field-label">SP 实体 ID</span>、<span class="field-label">SP 断言消费者服务 URL</span>）。只有<strong>全部</strong>填写后 SSO 才会激活；部分填写的表单保持停用状态。</li>
        <li>点击 <span class="btn-label">保存 SAML 配置</span>。</li>
    </ol>

    <h3>同时运行本地登录和 SSO</h3>
    <p>默认情况下，启用 SSO <strong>不会</strong>关闭本地用户名/密码表单——登录页面同时显示 <strong>Sign in with SSO</strong> 按钮<em>和</em>本地登录选项，两者可并排使用。此行为由单个本地登录开关控制：</p>
    <table>
        <tr><th>模式</th><th>用户看到的内容</th></tr>
        <tr><td><strong>本地登录已启用</strong>（默认）</td><td>SSO 按钮<em>和</em>用户名/密码表单，可同时使用。</td></tr>
        <tr><td><strong>本地登录已禁用</strong>（仅 SSO）</td><td>SSO 是普通用户的唯一登录方式。指定的<strong>紧急访问管理员</strong>账户仍可本地登录，确保身份提供商出现问题时不会将所有人锁定在外。</td></tr>
    </table>
    <p>如果 SAML 实际上未配置，该开关将被忽略，本地登录始终可用（防锁定安全网）。</p>

    <h3>紧急访问：同时允许 SAML 和本地登录（配置文件）</h3>
    <p>本地登录开关有两种设置方式。配置文件设置（如果存在）<strong>优先于数据库值</strong>——这是一种无需数据库访问的紧急访问控制，因此即使 SSO 出现问题，您也可以随时恢复本地登录。</p>
    <table>
        <tr><th>位置</th><th>方法</th></tr>
        <tr><td>管理 &rarr; SAML SSO 页面</td><td>在<strong>连接设置</strong>卡片中，勾选或取消勾选 <span class="field-label">允许本地用户名/密码登录（除 SSO 外）</span>，然后点击 <span class="btn-label">保存 SAML 配置</span>。这会写入 <code>local_login_enabled</code> 设置（默认启用）；无需 SQL。</td></tr>
        <tr><td>配置文件（优先生效）</td><td>在 <code>config/config.php</code> 的 <code>auth</code> 块中，设置 <code>'local_login_enabled' =&gt; true</code> 可使本地登录始终可用（本地 + SSO 并用），或设置为 <code>false</code> 仅使用 SSO。此设置<strong>覆盖</strong>上方的切换开关；设置期间，SAML 页面上的复选框显示为只读。删除该行后即可再次从界面管理。编辑 <code>config.php</code> 后需重启容器。</td></tr>
    </table>
    <p>要在<strong>同时运行 SAML 和本地登录</strong>且不进行数据库更改的情况下，按上述方式配置 SAML，并将以下内容添加到 <code>config/config.php</code> 的 <code>auth</code> 块中，然后重启容器：</p>
    <pre><code>'auth' =&gt; [
    // ...
    // Break-glass: true = local login always available alongside SSO;
    // false = SSO-only (break-glass admin can still log in locally).
    'local_login_enabled' =&gt; true,
],</code></pre>
</div>

<div class="doc-section" id="admin-ai">
    <h2>AI 集成</h2>
    <p>启用 AI 驱动的功能，包括评估备注润色、控制措施建议、供应商评述、对 FAIR 结果的通俗解释（AI 绝不会设置或更改任何数字）、合同审查、供应商隐私审查和报告语言辅助。转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">AI 集成</span> 选择提供商并输入其 API 密钥。同一时间只有一个平台处于启用状态。FAIR / Structured Output 模型仅适用于 OpenWebUI。</p>
    <p>支持的 AI 平台：</p>
    <ul>
        <li><strong>Anthropic (Claude)</strong> &mdash; 直接连接到 Claude 的原生 API（例如 <code>claude-opus-4-8</code>）。粘贴您的 Anthropic API 密钥；端点默认为标准 Messages URL。支持实时<strong>网络搜索</strong>，因此违规警报和 OSINT 扫描基于当前的引用来源。</li>
        <li><strong>OpenAI (ChatGPT)</strong> &mdash; 直接连接到 OpenAI（例如 <code>gpt-4o</code>）。粘贴您的 OpenAI API 密钥。对于违规和 OSINT 扫描，使用具有网络搜索功能的模型（默认 <code>gpt-4o-search-preview</code>），确保扫描基于实时来源。</li>
        <li><strong>OpenWebUI</strong> &mdash; 针对 OpenAI 兼容端点的 JWT 持有者令牌。</li>
        <li><strong>LibreChat</strong> &mdash; API 密钥身份验证，基于代理；代理自行管理其模型和采样。</li>
        <li><strong>自定义</strong> &mdash; 粘贴 curl 风格的标题和正文模板，适用于任何其他 OpenAI 兼容（或编排器）端点。</li>
    </ul>
    <p><strong>选择和加载模型：</strong>输入并<strong>保存</strong>密钥后，点击 <span class="btn-label">Load models</span> 获取模型列表。该按钮位于 OpenWebUI 和 OpenAI 卡片上，以及仅适用于 OpenWebUI 的共享 FAIR 模型字段旁边。对于 Anthropic，请直接输入模型名称（例如 <code>claude-opus-4-8</code>）。</p>
    <p><strong>违规警报基础：</strong>违规和 OSINT 扫描器需要能够搜索网络的提供商。<strong>Anthropic (Claude)</strong> 和 <strong>OpenAI (ChatGPT)</strong> 均原生支持；OpenWebUI / LibreChat 仅在底层代理具有浏览功能时支持；自定义平台仅在配置了网络搜索 URL 时支持。</p>
    <p>活跃的 AI 提供商还为<strong>评估问题的自动翻译</strong>提供支持（请参阅 <a href="#language">更改语言</a>）。</p>
</div>

<!-- ================================================================
     LARGE DATABASE BACKUPS
     ================================================================ -->
<div class="doc-section" id="admin-backup">
    <h2>大型数据库备份与恢复</h2>
    <p><strong>只有超级管理员可以打开此页面。</strong></p>
    <p>备份和恢复（<span class="menu-label">管理</span> &rarr; <span class="menu-label">数据库备份</span>）可处理<strong>数 GB 的数据库</strong>以及接近 <strong>1&nbsp;GB</strong> 的单条记录。每次升级前请创建备份并下载，并在服务器之外保留一份副本。恢复会替换所有当前数据；您需键入 <code>RESTORE</code> 进行确认。</p>
    <div class="callout callout-info">
        <strong>对于超大型数据库：</strong>多 GB 文件的备份或恢复可能需要一段时间 &mdash; 请保持页面打开直至操作完成。超大型数据集（数十 GB）最好通过服务器命令行进行恢复。
    </div>
</div>

<div class="doc-section" id="admin-updates">
    <h2>平台更新</h2>
    <p>管理员可以在平台中检查新版本。转到 <span class="menu-label">管理</span> &rarr; <span class="menu-label">版本</span>。</p>
    <ol class="steps">
        <li><strong>当前状态</strong>卡片显示您的 <span class="field-label">已安装版本</span> 以及是否有更新版本可用。</li>
        <li>每次打开该页面时，它都会检查注册表。如果您的注册表需要登录，请打开 <span class="field-label">更新服务器</span> 卡片中的 <strong>Registry credentials</strong>。注册表地址本身是固定的。</li>
        <li>打开页面上的建议升级步骤并在主机上执行：备份、下载新镜像，然后替换容器。</li>
    </ol>
    <p><strong>主机升级还是“升级”按钮？</strong>主机升级会替换整个容器，包括操作系统及其安全修复。“升级”按钮仅替换应用程序文件。</p>
    <div class="callout callout-danger">
        <strong>从 3.0.1 或更早版本迁移到 3.1.0：</strong>请使用主机升级。首次启动会将数据库文件夹升级到 MariaDB 11.8。此操作无法撤销，旧镜像将无法再打开该文件夹。请先在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">数据库备份</span> 中创建备份并下载。切勿运行 <code>docker compose down -v</code>：它会删除您的数据库。
    </div>
</div>


<!-- ================================================================
     FAQ (SEARCHABLE)
     ================================================================ -->
<div class="doc-section" id="faq">
    <h2>常见问题</h2>
    <p>在下方输入关键词可即时筛选问题——例如<em>语言</em>、<em>VID</em>、<em>入驻</em>、<em>Grip</em> 或<em>密码</em>。</p>
    <div class="faq-search-wrap">
        <input type="text" id="faqSearch" class="faq-search" placeholder="搜索常见问题&hellip;" aria-label="Search frequently asked questions" autocomplete="off">
    </div>
    <p class="faq-count" id="faqCount"></p>
    <div id="faqList">

        <details class="faq-item"><summary>用户可以同时使用 SSO 和本地密码登录吗？<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>可以。启用 SAML/SSO 默认<strong>不会</strong>关闭本地登录：登录页面同时显示<strong>使用 SSO 登录</strong>按钮和本地用户名/密码选项。您可以通过 <span class="menu-label">管理</span> &rarr; <span class="menu-label">SAML SSO</span> 页面上的<strong>允许本地用户名/密码登录</strong>复选框控制此项（保持勾选则两者并行；取消勾选则仅使用 SSO，此时应急管理员仍可本地登录）。如需不依赖数据库的应急控制，可在 <code>config/config.php</code> 中通过 <code>'local_login_enabled' =&gt; true</code> 强制启用同一设置，它会覆盖复选框。请参阅 <a href="#admin-saml">SAML / SSO</a>。</p></div></details>

        <details class="faq-item"><summary>SSO 配置错误，无人能够登录。如何恢复访问？<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>使用紧急访问控制：在 <code>config/config.php</code> 的 <code>auth</code> 块中，设置 <code>'local_login_enabled' =&gt; true</code> 并重启容器。这将重新启用本地用户名/密码表单，无论数据库设置如何，您都可以登录并修复 SAML 配置。请参阅 <a href="#admin-saml">SAML / SSO</a>。</p></div></details>

        <details class="faq-item"><summary>如何更改平台语言？<span class="faq-tag">语言</span></summary>
            <div class="faq-body"><p>点击右上角的 <strong>Profile</strong>，打开 <strong>Language Preference</strong> 卡片，选择您的语言，然后点击 <strong>Update Language</strong>。这只会更改您自己的界面。请参阅 <a href="#language">更改语言</a>。</p></div></details>

        <details class="faq-item"><summary>支持哪些语言？<span class="faq-tag">语言</span></summary>
            <div class="faq-body"><p>英语、西班牙语、意大利语、乌克兰语、中文（简体）、印地语、法语和葡萄牙语。您的管理员决定这些语言中哪些出现在您的列表中；英语始终可用。</p></div></details>

        <details class="faq-item"><summary>我更改了语言，但部分文字仍显示英语。这是为什么？<span class="faq-tag">语言</span></summary>
            <div class="faq-body"><p>即使切换语言后，仍有几种不同的内容可能保持英文：</p>
            <ul>
                <li><strong>尚未翻译的界面文本。</strong>只要您的语言存在对应翻译，菜单、按钮和标签就会被翻译。如果某个特定字符串尚未翻译成您的语言，它会回退为英文而不是显示空白——因此您偶尔可能看到英文标签。</li>
                <li><strong>任何输入的内容。</strong>您或您的供应商输入的内容——供应商名称、备注、上传的文档名、自由文本答案——都会按其撰写时的原样显示，无论当时使用的是哪种语言。</li>
                <li><strong>没有 AI 提供商时的评估问题。</strong>供应商评估<em>问题</em>文本只有在您的管理员配置了 AI 提供商时才会自动翻译；如果没有，问题将保持其撰写时的语言。存储的答案值始终保持英文，以确保评分一致。</li>
                <li><strong>电子邮件和部分第三方组件</strong>不受您的语言设置控制。</li>
            </ul>
            <p>如果您看到某个本应翻译但未翻译的界面标签，请告知您的管理员，以便补充缺失的文本。</p></div></details>

        <details class="faq-item"><summary>为什么我无法提交供应商进行审查？<span class="faq-tag">入驻</span></summary>
            <div class="faq-body"><p>供应商只有在完成<strong>采购入驻</strong>（设置为<strong>是</strong>）并拥有有效的 4&ndash;8 位<strong>供应商 ID（VID）</strong>后才能提交。打开供应商，在<strong>供应商信息</strong>卡片上填写这两项，保存后再次点击<strong>提交审查</strong>。请参阅 <a href="#onboarding-workflow">供应商入驻</a> 和 <a href="#troubleshooting">故障排除</a>。</p></div></details>

        <details class="faq-item"><summary>什么是供应商 ID（VID），从哪里获取？<span class="faq-tag">入驻</span></summary>
            <div class="faq-body"><p>VID 是供应商入驻时由采购系统分配给供应商的 4&ndash;8 位数字，它将此处的供应商与您的采购和财务记录关联起来。如果没有 VID，说明供应商尚未完成采购入驻。</p></div></details>

        <details class="faq-item"><summary>我的供应商上的字段显示为“VSU Onboarded”，但指南称之为“采购入职”。到底是哪个？<span class="faq-tag">引入</span></summary>
            <div class="faq-body"><p>它们是同一个字段。它已更名为更清晰的<strong>“采购入职”</strong>。早期版本中制作的模板仍可能显示旧名称；管理员可以在模板生成器中更改问题文本。</p></div></details>

        <details class="faq-item"><summary>我在侧边栏中看不到法务板块。为什么？<span class="faq-tag">法务</span></summary>
            <div class="faq-body"><p>只有当管理员在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中启用了 CCPA 或 CLM 模块时它才会出现，且仅对其所在组可使用该模块的人员显示。请参阅<a href="#legal-overview">法务板块</a>。</p></div></details>

        <details class="faq-item"><summary>谁可以查看和编辑合同？<span class="faq-tag">法务</span></summary>
            <div class="faq-body"><p>默认情况下，法务和管理员管理合同，网络 TPRM 阅读和评论，采购处理受理和起草并阅读其余内容。法务可以选择更严格的策略或限制某一份合同。请参阅<a href="#legal-clm-access">合同访问策略</a>。</p></div></details>

        <details class="faq-item"><summary>采购的“合同”和法务的“合同 (CLM)”有什么区别？<span class="faq-tag">法务</span></summary>
            <div class="faq-body"><p><span class="menu-label">法务</span> &rarr; <span class="menu-label">合同 (CLM)</span> 是起草、谈判、签署和续约合同的地方。<span class="menu-label">采购</span> &rarr; <span class="menu-label">合同</span> 列出随供应商归档的合同文件。在 CLM 中签署的合同会自动归档到那里，到期日期相同。</p></div></details>

        <details class="faq-item"><summary>如何知道某个供应商是否受 CCPA 约束？<span class="faq-tag">法务</span></summary>
            <div class="faq-body"><p>查看供应商页面上的<strong>加州隐私 (CCPA)</strong> 卡片，或打开 <span class="menu-label">法务</span> &rarr; <span class="menu-label">CCPA 供应商</span>。状态来自入驻答复或手动设置。请参阅 <a href="#legal-ccpa">CCPA 供应商</a>。</p></div></details>

        <details class="faq-item"><summary>我在哪里签署合同？<span class="faq-tag">法务</span></summary>
            <div class="faq-body"><p>如果您是签署授权人，请打开侧边栏顶部的 <span class="menu-label">待签署</span>。其他人通过其电子邮件中的链接签署。请参阅<a href="#legal-clm-signing-authorities">签署授权人</a>和<a href="#legal-contract-signature">电子签名</a>。</p></div></details>

        <details class="faq-item"><summary>供应商的"AI Review"状态是什么意思？<span class="faq-tag">AI 审查</span></summary>
            <div class="faq-body"><p>这是专为服务使用 AI 的供应商设立的独立审查状态，以便与普通审查分开追踪。Cyber TPRM 用户或管理员使用 <strong>Force AI Review</strong> 链接将供应商移入此状态。请参阅 <a href="#ai-review">供应商 AI 审查</a>。</p></div></details>

        <details class="faq-item"><summary>我看不到"Force AI Review"链接。这是为什么？<span class="faq-tag">AI 审查</span></summary>
            <div class="faq-body"><p>该链接仅在您具有审批权限、供应商的 <strong>Services Use AI</strong> 字段为<strong>是</strong>、且供应商尚未处于 AI Review 状态时才会显示。</p></div></details>

        <details class="faq-item"><summary>采购网络安全状态页面是什么？<span class="faq-tag">采购</span></summary>
            <div class="faq-body"><p>这是一个通俗易懂的页面（<strong>TPRM &rarr; Procurement &rarr; Cyber Status</strong>），采购团队可以查看网络安全团队正在审查哪些供应商，以及阅读网络安全团队发布的带日期更新。请参阅 <a href="#procurement-cyber-status">采购网络安全状态</a>。</p></div></details>

        <details class="faq-item"><summary>采购团队如何收到更新邮件？<span class="faq-tag">采购</span></summary>
            <div class="faq-body"><p>管理员在 <strong>Admin &rarr; Email Settings</strong> 下开启 <strong>Procurement Update Digest</strong> 并添加收件人地址。邮件每周发送一次（默认周一上午 7:00），也可按需立即发送。</p></div></details>

        <details class="faq-item"><summary>Grip 是什么，在这里有什么作用？<span class="faq-tag">集成</span></summary>
            <div class="faq-body"><p>Grip Security 发现组织内使用的 SaaS 应用。连接后（<strong>Admin &rarr; Shadow SaaS</strong>），平台会自动将这些应用、用户数量、风险评分和警报拉取到您的影子 SaaS 列表中。请参阅 <a href="#shadow-saas-grip">Grip 影子 SaaS 集成</a>。</p></div></details>

        <details class="faq-item"><summary>Grip 和 Hero 集成有什么区别？<span class="faq-tag">集成</span></summary>
            <div class="faq-body"><p>两者都从第三方发现服务（Grip Security 或 HERO Security）向同一影子 SaaS 列表提供数据，并共享 Zscaler 封锁和计划重新加载任务。它们<strong>互斥</strong>：启用其中一个会禁用另一个，因此您只需运行组织所使用的提供商。请参阅 <a href="#shadow-saas-hero">Hero 影子 SaaS 集成</a>。</p></div></details>

        <details class="faq-item"><summary>我的 Grip"测试连接"失败。应该检查什么？<span class="faq-tag">集成</span></summary>
            <div class="faq-body"><p>确认 <strong>Server（Tenant Base URL）</strong>以 <code>/public/saas</code> 结尾，<strong>API Token</strong> 是最新的，以及您的服务器可以访问 Grip 端点。令牌错误会报告 <em>"Unauthorized — token rejected"</em>；URL 错误会报告 <em>"Endpoint not found — check base URL"</em>。</p></div></details>

        <details class="faq-item"><summary>Zscaler 集成有什么作用？<span class="faq-tag">集成</span></summary>
            <div class="faq-body"><p>当您<strong>拒绝</strong>一个未经授权的应用时，平台可以将其网络域名添加到您的 Zscaler 账户中的封锁 URL 类别，使人们无法访问它。之后对已拒绝的应用点击<strong>允许</strong>，会将其作为供应商入驻并解除封锁。请参阅 <a href="#zscaler">Zscaler 封锁集成</a>。</p></div></details>

        <details class="faq-item"><summary>影子 SaaS 应用上"允许"、"拒绝"和"忽略"有什么区别？<span class="faq-tag">集成</span></summary>
            <div class="faq-body"><p><strong>允许</strong>开始将该应用作为供应商引入；<strong>拒绝</strong>将其标记为未经批准（并可在 Zscaler 中阻止它）；<strong>忽略</strong>将其从列表中隐藏。已忽略的应用即使在以后同步后仍保持忽略状态。</p></div></details>

        <details class="faq-item"><summary>如何快速找到某个页面或设置？<span class="faq-tag">常规</span></summary>
            <div class="faq-body"><p>按 <code>/</code> 或 <code>Ctrl+K</code>，或点击侧边栏顶部的 <span class="btn-label">搜索</span>，然后输入其名称的一部分。</p></div></details>

        <details class="faq-item"><summary>谁可以看到 GRC 模块？<span class="faq-tag">访问权限</span></summary>
            <div class="faq-body"><p>属于 <strong>Administrator</strong>、<strong>Cyber GRC</strong> 或 <strong>Auditor</strong> 群组的用户可以看到完整模块。GRC Contributors 看到的 GRC 菜单较短，包含任务收件箱、评估问卷和风险登记册。如果您看不到该模块，请联系管理员将您添加到相应的群组。请参阅 <a href="#roles">用户角色与权限</a>。</p></div></details>

        <details class="faq-item"><summary>如何开启双因素身份验证（2FA）？<span class="faq-tag">账户</span></summary>
            <div class="faq-body"><p>打开 <strong>Profile</strong>，使用 <strong>Two-Factor Authentication（TOTP）</strong>卡片，通过 Google Authenticator 或 Microsoft Authenticator 等身份验证器应用启用。</p></div></details>

        <details class="faq-item"><summary>我可以保存或打印此文档吗？<span class="faq-tag">常规</span></summary>
            <div class="faq-body"><p>可以，由管理员操作。管理员在产品中打开左侧侧边栏的 <strong>Documentation</strong>（只有管理员有此链接），然后点击该页面顶部的 <strong>Download PDF</strong>，将生成包含封面、目录和页码的格式化文档。</p></div></details>

        <details class="faq-item"><summary>如何确认我当前运行的版本？<span class="faq-tag">常规</span></summary>
            <div class="faq-body"><p>管理员可以查看<strong>管理 &rarr; 版本</strong>。本指南介绍的是 <strong>v3.1.0</strong>。请参阅<a href="#admin-updates">更新平台</a>。</p></div></details>

    </div>
    <p class="faq-no-results" id="faqNoResults">没有与您搜索内容匹配的问题，请尝试其他关键词。</p>
</div>


<!-- ================================================================
     TROUBLESHOOTING
     ================================================================ -->
<div class="doc-section" id="troubleshooting">
    <h2>故障排除</h2>

    <h3>为什么通过采购流程入驻至关重要（VID 和采购入驻规则）</h3>
    <p>这是阻止供应商推进的最常见原因，因此值得深入了解。在供应商记录上记录两项采购信息之前，草稿供应商上的 <strong>Submit for Review</strong> 按钮<strong>不起作用</strong>：</p>
    <ul>
        <li><strong>Procurement Onboarding = 是</strong> &mdash; 确认供应商已通过您组织的采购流程完成设置和审查。</li>
        <li>有效的<strong>供应商 ID（VID）</strong> &mdash; 采购分配给供应商的 4&ndash;8 位数字。</li>
    </ul>
    <p>为什么要强制执行此规则？因为 VID 是将此供应商与采购、财务和合同记录关联的共享键。如果网络安全团队审查并批准了一个采购从未入驻的供应商，就会出现重复或"幽灵"供应商、无法追溯到实际采购订单的安全工作，以及无法对账的报告。先要求完成采购入驻，可确保安全审查和采购记录指向同一个真实的供应商。</p>
    <div class="callout callout-warning">
        <strong>修复方法：</strong>打开供应商，在<strong>供应商信息</strong>卡片上将 <strong>Procurement Onboarding</strong> 设置为<strong>是</strong>，并从采购系统输入 4&ndash;8 位<strong>供应商 ID（VID）</strong>。保存后，再次点击<strong>提交审查</strong>。如果您还没有 VID，说明供应商尚未完成采购入驻——请先从那里开始。
    </div>

    <h3>常见问题及解决方法</h3>
    <table class="doc-table">
        <tr><th>症状</th><th>可能原因与修复方法</th></tr>
        <tr><td>"Cannot submit: Vendor must be onboarded at VSU before submission&hellip;"</td><td><strong>Procurement Onboarding</strong> 字段未设置为<strong>是</strong>。在供应商信息卡片上将其设置为是并保存。</td></tr>
        <tr><td>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits)&hellip;"</td><td><strong>Vendor ID</strong> 缺失或不是 4&ndash;8 位数字。请从采购系统输入有效的 VID。</td></tr>
        <tr><td>"Only draft requests can be submitted for review."</td><td>供应商已超出草稿阶段。您只能提交仍处于 <strong>Draft</strong> 状态的申请。</td></tr>
        <tr><td><strong>Submit for Review</strong> 按钮不可见</td><td>该按钮仅在您具有编辑权限且供应商处于 <strong>Draft</strong> 状态时显示。</td></tr>
        <tr><td>没有显示 <strong>Force AI Review</strong> 链接</td><td>在强制 AI 审查之前，请将供应商的 <strong>Services Use AI</strong> 设置为<strong>是</strong>。</td></tr>
        <tr><td>"Too many sign-in attempts. Please wait a few minutes and try again."</td><td>来自您网络地址的针对此用户名的错误密码次数过多。请等待，最长为锁定时间（默认 30 分钟），然后使用正确的密码重试。</td></tr><tr><td>"Account is locked. Please try again in ... minute(s)."</td><td>错误尝试次数已达到<strong>管理 &rarr; 常规</strong>中设置的上限。请等待所显示的时间，或请管理员在<strong>管理 &rarr; 用户</strong>中点击您姓名旁边的 <span class="btn-label">解锁</span>。设置新密码也会解除锁定。只有超级管理员才能解锁管理员账户。</td></tr><tr><td>我在侧边栏中看不到 GRC 模块</td><td>您需要属于 <strong>Administrator</strong>、<strong>Cyber GRC</strong> 或 <strong>Auditor</strong> 群组。请联系管理员。GRC Contributors 看到的 GRC 菜单较短：任务收件箱、评估问卷和风险登记册。</td></tr>
        <tr><td>我的语言更改未被保存</td><td>确认您点击了 <strong>Update Language</strong>（而不仅仅是更改了下拉选择），并且该语言已被管理员启用。</td></tr>
        <tr><td>Grip"测试连接"失败</td><td>检查基础 URL 是否以 <code>/public/saas</code> 结尾，以及 API 令牌是否有效且最新。</td></tr>
        <tr><td>拒绝影子 SaaS 应用未在 Zscaler 中封锁它</td><td>必须启用并配置 Zscaler 封锁，且指定的 <strong>URL Category</strong> 必须已在 Zscaler 中存在。</td></tr>
        <tr><td>采购没有收到摘要邮件</td><td>在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">电子邮件设置</span> 中，打开<strong>采购</strong>选项卡，确认摘要已启用并设置了收件人，<strong>采购更新摘要</strong>任务已在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">调度器</span> 中开启，并且测试邮件能够送达。</td></tr>
        <tr><td>“升级”按钮提示“Could not fetch manifest”</td><td>访问镜像注册表时出现网络问题。在<strong>管理 &rarr; 版本</strong>中，<strong>更新服务器</strong>卡片显示注册表名称，该名称无法更改。请检查服务器能否访问该地址；如果注册表需要登录，还请检查该页面上的 <strong>Registry credentials</strong> 是否正确。</td></tr>
        <tr><td>侧边栏中缺少法务板块</td><td>在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中启用 CCPA 或 CLM 模块，并检查您是否属于<strong>法务</strong>组（或其他可使用它的组）。</td></tr>
        <tr><td>无法将合同移至“待签署”</td><td>最新版本仍有修订、批注或隐藏文本，缺少某项审批，或需要最终审查。合同页面会指明原因。</td></tr>
        <tr><td>无法编辑合同或向其上传文件</td><td>合同已锁定待签署、正在等待签署，或处于仅法务可编辑的状态。法务可以授予采购用户对该合同的编辑权限。合同签署完成、到期或终止后，无法再授予。</td></tr>
        <tr><td>合同上显示“未关联供应商”</td><td>供应商名称是键入的，但未从列表中选择。编辑合同详情，键入名称并选取供应商。</td></tr>
        <tr><td>合同上未提供 AI 审查</td><td>在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">功能</span> 中启用 <span class="field-label">合同 AI 审查</span>，并在 <span class="menu-label">管理</span> &rarr; <span class="menu-label">AI 集成</span> 中设置平台。达到每月限额也会使其停止。</td></tr>
        <tr><td>连接时 Acrobat Sign 返回“invalid request”</td><td>在 <span class="field-label">账户登录地址（可选）</span> 中输入您账户自己的地址。请参阅 <a href="#legal-clm-acrobat-sign">Adobe Acrobat Sign 连接器</a>。</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>仍然遇到问题？</strong>记下屏幕上的确切消息以及您所在的页面，然后联系您的平台管理员。管理员可以查看 <strong>Admin &rarr; Activity Log</strong> 以获取详细信息。
    </div>
</div>


<!-- ================================================================
     GLOSSARY
     ================================================================ -->
<div class="doc-section" id="glossary">
    <h2>术语表</h2>
    <table class="doc-table">
        <tr><th>术语</th><th>定义</th></tr>
        <tr><td><strong>ACL</strong></td><td>访问控制列表（Access Control List）&mdash; 定义群组中用户可执行的操作</td></tr>
        <tr><td><strong>Action Plan</strong></td><td>供应商专属标签页，用于安排后续行动（联系、发送评估、强制年度审查），并附带截止日期、负责人和状态备注；由 Vendor Remediation Schedule 任务每日触发</td></tr>
        <tr><td><strong>AI Review</strong></td><td>供应商入驻状态，用于服务使用 AI 的供应商，在审查过程中单独跟踪</td></tr>
        <tr><td><strong>评估</strong></td><td>使用统一问卷进行的某一时间点的合规评价</td></tr>
        <tr><td><strong>CCPA</strong></td><td>《加州消费者隐私法》：赋予加州居民对其个人信息的权利，并对与供应商的合同设定条款要求的法律（请参阅 <a href="#legal-ccpa">CCPA 供应商</a>）</td></tr>
        <tr><td><strong>完成证书</strong></td><td>关于谁在何时以何种方式签署合同的记录，添加到已签署合同中</td></tr>
        <tr><td><strong>CIS Controls</strong></td><td>Center for Internet Security Controls &mdash; 一套按优先级排列的安全最佳实践</td></tr>
        <tr><td><strong>CLM</strong></td><td>合同生命周期管理：用于起草、谈判、签署和续约合同的模块（请参阅<a href="#legal-contracts">合同 (CLM)</a>）</td></tr>
        <tr><td><strong>CMMC</strong></td><td>网络安全成熟度模型认证（Cybersecurity Maturity Model Certification）&mdash; 美国国防部承包商的必要要求</td></tr>
        <tr><td><strong>COI</strong></td><td>保险证明：证明供应商所持保障的文件（请参阅<a href="#legal-clm-insurance">保险证明</a>）</td></tr>
        <tr><td><strong>符合性状态</strong></td><td>某项要求是符合、部分符合、不符合、不适用还是未评估</td></tr>
        <tr><td><strong>Control</strong></td><td>为满足合规要求而实施的具体安全措施</td></tr>
        <tr><td><strong>Crosswalk</strong></td><td>两个框架之间的映射，显示哪些要求相互重叠</td></tr>
        <tr><td><strong>CSF</strong></td><td>NIST Cybersecurity Framework &mdash; 广泛使用的网络安全风险管理框架</td></tr>
        <tr><td><strong>Custom Field / Custom Data</strong></td><td>没有标准供应商列的、组织特定的入驻字段；按供应商采集并显示在供应商的自定义数据标签页上，可按角色控制可见性（请参阅 <a href="#custom-onboarding">自定义入驻字段</a>）</td></tr>
        <tr><td><strong>Domain</strong></td><td>安全问题的类别（例如治理、身份与访问管理）</td></tr>
        <tr><td><strong>Evidence</strong></td><td>证明合规声明的文档、截图或文件</td></tr>
        <tr><td><strong>FAIR</strong></td><td>信息风险因素分析（Factor Analysis of Information Risk）&mdash; 一种定量风险分析方法</td></tr>
        <tr><td><strong>FairScore</strong></td><td>根据评估回复计算的总体成熟度评分。在界面上标示为 <strong>CSF 成熟度评分</strong></td></tr>
        <tr><td><strong>Finding</strong></td><td>审计过程中发现的问题（不合规、观察、改进机会或优势）</td></tr>
        <tr><td><strong>Framework</strong></td><td>合规标准，例如 SOC 2、ISO 27001、PCI DSS 等</td></tr>
        <tr><td><strong>差距 (CCPA)</strong></td><td>供应商问卷中不满足要求的答复，附其引用依据和严重程度列出</td></tr>
        <tr><td><strong>GRC</strong></td><td>治理、风险与合规</td></tr>
        <tr><td><strong>Grip</strong></td><td>Grip Security &mdash; 一种发现正在使用的 SaaS 应用的服务；可为影子 SaaS 列表提供数据（请参阅 <a href="#shadow-saas-grip">Grip 影子 SaaS 集成</a>）</td></tr>
        <tr><td><strong>Hero</strong></td><td>HERO Security &mdash; 可为影子 SaaS 列表提供数据的替代影子 SaaS 发现服务（与 Grip 互斥；请参阅 <a href="#shadow-saas-hero">Hero 影子 SaaS 集成</a>）</td></tr>
        <tr><td><strong>HIPAA</strong></td><td>健康保险流通与责任法案（Health Insurance Portability and Accountability Act）&mdash; 美国医疗数据保护法律</td></tr>
        <tr><td><strong>ISO 27001</strong></td><td>信息安全管理体系国际标准</td></tr>
        <tr><td><strong>成熟度评级</strong></td><td>表示某项安全实践成熟程度的分数：默认从 1（初始）到 4（已管理），使用自定义成熟度模型时最高可到 5</td></tr>
        <tr><td><strong>通知截止日</strong></td><td>告知合同相对方合同将不续约的最后日期</td></tr>
        <tr><td><strong>NIST 800-171</strong></td><td>NIST 保护受控未分类信息（CUI）的指南</td></tr>
        <tr><td><strong>PCI DSS</strong></td><td>支付卡行业数据安全标准</td></tr>
        <tr><td><strong>手册</strong></td><td>法务对每项合同条款的立场：首选措辞、备选措辞和红线</td></tr>
        <tr><td><strong>PII</strong></td><td>个人可识别信息（Personally Identifiable Information）（姓名、电子邮件、地址等）</td></tr>
        <tr><td><strong>采购入职</strong></td><td>确认（是/否）供应商已通过您的采购流程完成设置；提交供应商审查之前，须填写此项以及有效的 VID。（一些较旧的模板称之为“VSU Onboarded”。）</td></tr>
        <tr><td><strong>修订对比稿</strong></td><td>以修订形式显示每处更改的合同副本</td></tr>
        <tr><td><strong>要求</strong></td><td>合规框架中的特定条款或控制目标</td></tr>
        <tr><td><strong>运行手册</strong></td><td>合同页面上针对特定主题（例如 CCPA）的检查清单</td></tr>
        <tr><td><strong>SaaS</strong></td><td>软件即服务（Software as a Service）&mdash; 通过网络访问的云应用</td></tr>
        <tr><td><strong>Shadow SaaS</strong></td><td>组织中使用但从未经过正式批准或评估的 SaaS 应用</td></tr>
        <tr><td><strong>签署授权人</strong></td><td>在应用内代表公司签署合同的人员</td></tr>
        <tr><td><strong>SOC 2</strong></td><td>服务组织控制 2 型（Service Organization Control Type 2）&mdash; 服务机构的信任服务标准</td></tr>
        <tr><td><strong>SPII</strong></td><td>敏感个人可识别信息（社会安全号码、财务数据、健康记录）</td></tr>
        <tr><td><strong>SRS</strong></td><td>安全风险评分卡（Security Risk Scorecard）&mdash; 平台对供应商的外部安全评级/评分</td></tr>
        <tr><td><strong>SSC (SecurityScorecard)</strong></td><td>第三方安全字母评级（A&ndash;F），在连接 Grip 时为 Grip 发现的应用和供应商显示</td></tr>
        <tr><td><strong>Subprocessor</strong></td><td>供应商自己的下游供应商；被您的多家供应商共用的同一子处理方表明供应链集中度（请参阅 <a href="#tprm-fourth-party">第四方风险</a>）</td></tr>
        <tr><td><strong>等级（Tier）</strong></td><td>供应商对您的关键程度，在网络审查期间设定：1 级 - 关键（每月重新评分）、2 级 - 标准（每 90 天重新评分）或 3 级 - 低优先级（每年重新评分）</td></tr><tr><td><strong>TPRM</strong></td><td>第三方风险管理（Third Party Risk Management）</td></tr>
        <tr><td><strong>Unified Question</strong></td><td>映射到多个框架要求的单个安全问题</td></tr>
        <tr><td><strong>VID</strong></td><td>供应商 ID（Vendor ID）&mdash; 采购系统分配给供应商的 4&ndash;8 位标识符</td></tr>
        <tr><td><strong>VSU</strong></td><td>采购/供应商设置职能；"onboarded at VSU"意味着供应商已完成采购入驻</td></tr>
        <tr><td><strong>Zscaler</strong></td><td>一种可封锁网站域名的网络安全服务；集成后，未经授权的应用可在拒绝时被封锁（请参阅 <a href="#zscaler">Zscaler 封锁</a>）</td></tr>
    </table>
</div>


                </div><!-- /.doc-body -->

                <!-- Sticky right-side TOC (screen only) -->
                <nav class="doc-sidebar-toc" id="sidebarToc">
                    <h4>入门</h4>
                    <a href="#overview">平台概述</a>
                    <a href="#navigation">侧边栏导航</a>
                    <a href="#roles">用户角色与权限</a>
                    <a href="#first-login">首次登录</a>
                    <a href="#whats-new">3.1.0 新功能</a>
                    <a href="#language">更改语言</a>
                    <a href="#dashboard-modules">您的个人资料和仪表板</a>
                    <a href="#question-types">电话和 VAT 问题类型</a>

                    <h4>GRC — 快速入门</h4>
                    <a href="#grc-overview">什么是 GRC？</a>
                    <a href="#grc-getting-started">入门</a>
                    <a href="#grc-step1">第 1 步：创建评估</a>
                    <a href="#grc-step2">第 2 步：回答问题</a>
                    <a href="#grc-step3">第 3 步：上传证据</a>
                    <a href="#grc-step4">第 4 步：查看评分</a>
                    <a href="#grc-step5">第 5 步：生成报告</a>

                    <h4>GRC — 功能</h4>
                    <a href="#grc-fairscore">CSF 成熟度评分</a>
                    <a href="#grc-gaps">差距分析</a>
                    <a href="#grc-frameworks">框架</a>
                    <a href="#grc-controls">内部控制措施</a>
                    <a href="#grc-crosswalk">框架交叉对照</a>
                    <a href="#grc-evidence">证据库</a>
                    <a href="#grc-policies">策略管理</a>
                    <a href="#grc-audits">审计与发现</a>
                    <a href="#grc-risks">风险登记册</a>
                    <a href="#grc-monitors">持续监控</a>
                    <a href="#grc-tasks">任务收件箱</a>
                    <a href="#grc-dashboard">GRC 仪表盘</a>

                    <h4>TPRM 模块</h4>
                    <a href="#tprm-overview">什么是 TPRM？</a>
                    <a href="#tprm-add-vendor">添加供应商</a>
                    <a href="#tprm-lifecycle">供应商生命周期</a>
                    <a href="#assessment-respondent">评估受访者</a>
                    <a href="#assessment-stakeholder-copy">将评估发送给利益相关者</a>
                    <a href="#tprm-assessments">供应商评估</a>
                    <a href="#assessment-forms">评估表单与 AI 填充</a>
                    <a href="#tprm-action-plan">供应商行动计划</a>
                    <a href="#alternate-stakeholders">备用利益相关者</a>
                    <a href="#tprm-srs">SRS 评分</a>
                    <a href="#tprm-fair">FAIR 分析</a>
                    <a href="#tprm-fourth-party">第四方风险</a>
                    <a href="#tprm-shadow-saas">影子 SaaS</a>
                    <a href="#shadow-saas-requests">Shadow SaaS 请求</a>
                    <a href="#shadow-saas-privacy-alerts">Shadow SaaS 隐私警报</a>

                    <h4>入驻与采购</h4>
                    <a href="#onboarding-workflow">供应商入驻</a>
                    <a href="#custom-onboarding">自定义入驻字段</a>
                    <a href="#ai-review">AI 审查</a>
                    <a href="#procurement-cyber-status">采购网络安全状态</a>
                    <a href="#shadow-saas-grip">Grip 影子 SaaS 集成</a>
                    <a href="#posture-management-role">态势管理角色（Grip）</a>
                    <a href="#shadow-saas-hero">Hero 影子 SaaS 集成</a>
                    <a href="#zscaler">Zscaler 封锁</a>
                    <a href="#breach-alerts">违规/网络安全警报</a>

                    <h4>法务：CCPA 与合同</h4>
                    <a href="#legal-overview">法务板块</a>
                    <a href="#legal-ccpa">CCPA 供应商</a>
                    <a href="#legal-contracts">合同 (CLM)</a>
                    <a href="#legal-clm-create">创建和查找合同</a>
                    <a href="#legal-clm-ai">手册、AI 与运行手册</a>
                    <a href="#legal-clm-word">Word 网页版</a>
                    <a href="#legal-contract-portal">安全链接</a>
                    <a href="#legal-nda">自助式 NDA</a>
                    <a href="#employee-ndas">员工保密协议</a>
                    <a href="#legal-clm-final-review">最终审查</a>
                    <a href="#legal-clm-approval-rules">审批规则</a>
                    <a href="#legal-contract-signature">电子签名</a>
                    <a href="#legal-clm-signing-authorities">签署授权人</a>
                    <a href="#legal-clm-docusign">DocuSign 连接器</a>
                    <a href="#legal-clm-acrobat-sign">Acrobat Sign 连接器</a>
                    <a href="#legal-clm-execution-evidence">签署证据</a>
                    <a href="#legal-clm-renewals">续约与通知</a>
                    <a href="#legal-clm-insurance">保险证明</a>
                    <a href="#legal-clm-terms">生效条款</a>
                    <a href="#legal-clm-obligations">签署后的义务</a>
                    <a href="#legal-clm-credits">停机的服务抵扣</a>
                    <a href="#legal-clm-library">模板和已批准的条款</a>
                    <a href="#legal-clm-term-search">按条款搜索合同</a>
                    <a href="#legal-clm-access">合同访问策略</a>
                    <a href="#legal-clm-account-changes">账户变更时的职责</a>
                    <a href="#legal-clm-import">导入合同</a>
                    <a href="#legal-clm-delete">删除合同</a>
                    <a href="#legal-clm-settings">CLM 设置</a>

                    <h4>管理门户</h4>
                    <a href="#admin-pages">查找内容</a>
                    <a href="#admin-general">常规设置</a>
                    <a href="#admin-branding">品牌与主题</a>
                    <a href="#admin-super-admin">超级管理员层级</a>
                    <a href="#admin-users">用户管理</a>
                    <a href="#admin-acl-groups">ACL 群组</a>
                    <a href="#admin-templates">评估模板</a>
                    <a href="#admin-risk-scoring">风险评分与成熟度</a>
                    <a href="#workflow-rules">工作流规则</a>
                    <a href="#admin-ai-costs">AI 使用与成本</a>
                    <a href="#admin-email">邮件配置</a>
                    <a href="#admin-saml">SAML / SSO</a>
                    <a href="#admin-ai">AI 集成</a>
                    <a href="#admin-backup">大型数据库备份</a>
                    <a href="#admin-updates">平台更新</a>

                    <h4>帮助与参考</h4>
                    <a href="#faq">常见问题</a>
                    <a href="#troubleshooting">故障排除</a>
                    <a href="#glossary">术语表</a>
                </nav>

