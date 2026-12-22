
                <!-- Print-only: Cover Page -->
                <div class="print-cover">
                    <img class="cover-logo" src="<?php echo e($logoUrl); ?>" alt="Logo">
                    <div class="cover-rule"></div>
                    <h1>प्लेटफ़ॉर्म दस्तावेज़ीकरण</h1>
                    <div class="cover-edition">Governance, Risk &amp; Compliance &bull; Third Party Risk Management</div>
                    <div class="cover-version">संस्करण 3.1.0</div>
                    <div class="cover-rule-bottom"></div>
                    <div class="cover-meta">
                        <strong>दिनांक:</strong> <?php echo date('F j, Y'); ?><br>
                        <strong>वर्गीकरण:</strong> केवल आंतरिक उपयोग<br>
                        <strong>तैयार किया गया:</strong> GRC प्रशासन टीम द्वारा
                    </div>
                </div>

                <!-- Print-only: Introduction & Purpose -->
                <div class="print-intro">
                    <h2>परिचय</h2>

                    <h3>उद्देश्य</h3>
                    <p>यह दस्तावेज़ Fair TPRM &amp; GRC Platform के लिए व्यापक दस्तावेज़ीकरण प्रदान करता है। यह तृतीय-पक्ष जोखिम प्रबंधन, गवर्नेंस, जोखिम मूल्यांकन और अनुपालन संचालन में शामिल सभी कर्मियों के लिए एक उपयोगकर्ता मार्गदर्शिका और संदर्भ मैनुअल दोनों के रूप में कार्य करता है।</p>
                    <p>इच्छित दर्शकों में GRC विश्लेषक, अनुपालन अधिकारी, लेखापरीक्षक, IT सुरक्षा कर्मचारी, खरीद टीमें और सिस्टम प्रशासक शामिल हैं। चाहे आप अपना पहला अनुपालन मूल्यांकन कर रहे हों या किसी चल रहे ऑडिट कार्यक्रम का प्रबंधन कर रहे हों, यह मार्गदर्शिका आपको आवश्यक चरण-दर-चरण निर्देश प्रदान करती है।</p>

                    <h3>दायरा</h3>
                    <p>यह दस्तावेज़ीकरण निम्नलिखित प्लेटफ़ॉर्म मॉड्यूल और क्षमताओं को कवर करता है:</p>
                    <ul>
                        <li><strong>GRC मॉड्यूल</strong> &mdash; एकाधिक फ्रेमवर्क (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, NIST 800-171) में एकीकृत अनुपालन मूल्यांकन, आंतरिक नियंत्रण प्रबंधन, साक्ष्य संग्रह, नीति जीवनचक्र प्रबंधन, ऑडिट प्रबंधन, जोखिम रजिस्टर, निरंतर निगरानी और परिपक्वता स्कोरिंग</li>
                        <li><strong>TPRM मॉड्यूल</strong> &mdash; तृतीय-पक्ष विक्रेता ऑनबोर्डिंग, जोखिम टीयरिंग, सुरक्षा मूल्यांकन, मात्रात्मक जोखिम विश्लेषण (FAIR), बाहरी सुरक्षा स्कोरिंग, चतुर्थ-पक्ष जोखिम ट्रैकिंग और शैडो SaaS खोज</li>
                        <li><strong>Admin Portal</strong> &mdash; सिस्टम कॉन्फ़िगरेशन, उपयोगकर्ता और समूह प्रबंधन, ब्रांडिंग, ईमेल सेटिंग, SSO/SAML एकीकरण और AI प्लेटफ़ॉर्म कॉन्फ़िगरेशन</li>
                    </ul>

                    <h3>इस मार्गदर्शिका का उपयोग कैसे करें</h3>
                    <p>यह मार्गदर्शिका चार भागों में व्यवस्थित है। <strong>भाग 1 (आरंभ करना)</strong> प्लेटफ़ॉर्म नेविगेशन, उपयोगकर्ता भूमिकाएं और आपके पहले लॉगिन को कवर करता है। <strong>भाग 2 (GRC मॉड्यूल)</strong> अनुपालन मूल्यांकन प्रक्रिया का विस्तृत विवरण प्रदान करता है, जो आपका पहला मूल्यांकन बनाने से शुरू होकर साक्ष्य संग्रह, स्कोरिंग और रिपोर्ट निर्माण तक जाता है। <strong>भाग 3 (TPRM मॉड्यूल)</strong> विक्रेता जोखिम प्रबंधन को कवर करता है। <strong>भाग 4 (Admin Portal)</strong> सिस्टम प्रशासन को कवर करता है।</p>
                    <p>यदि आप प्लेटफ़ॉर्म में नए हैं, तो <em>आरंभ करना</em> अनुभाग से शुरू करें और फिर पाँच-चरणीय GRC क्विक स्टार्ट गाइड का पालन करें। प्रत्येक चरण में सटीक, क्लिक-दर-क्लिक निर्देश शामिल हैं।</p>

                    <h3>दस्तावेज़ परंपराएं</h3>
                    <p>इस दस्तावेज़ में, निम्नलिखित परंपराओं का उपयोग किया गया है:</p>
                    <ul>
                        <li><strong>बोल्ड टेक्स्ट</strong> महत्वपूर्ण अवधारणाओं या जोर को इंगित करता है</li>
                        <li><code>Code formatting</code> उन मानों को इंगित करता है जो आप टाइप करते हैं या सिस्टम-जनित संदर्भ</li>
                        <li>क्रमांकित चरण सूचियाँ क्रमानुसार पालन की जाने वाली अनुक्रमिक प्रक्रियाओं को इंगित करती हैं</li>
                        <li>कॉलआउट बॉक्स सुझाव, चेतावनियाँ और महत्वपूर्ण संदर्भ प्रदान करते हैं</li>
                    </ul>
                </div>

                <!-- Print-only: Table of Contents (populated by JS) -->
                <div class="print-toc">
                    <h2>विषय-सूची</h2>
                    <div id="tocBody"></div>
                </div>

                <!-- Main content body -->
                <div class="doc-body">

                <h1>प्लेटफ़ॉर्म दस्तावेज़ीकरण</h1>
                <p class="doc-subtitle">Fair TPRM &amp; GRC Platform &mdash; Version 3.1.0 &mdash; अंतिम अपडेट: <?php echo date('F j, Y'); ?></p>

                <div style="margin-bottom:20px;">
                    <button class="btn-doc" id="printBtn">PDF डाउनलोड करें</button>
                </div>

<!-- old doc-toc removed — print-toc above now serves as the on-screen TOC -->


<!-- ================================================================
     GETTING STARTED
     ================================================================ -->
<div class="doc-section" id="overview">
    <h2>प्लेटफ़ॉर्म अवलोकन</h2>
    <p>यह प्लेटफ़ॉर्म आपके संगठन की सुरक्षा स्थिति प्रबंधित करने के लिए दो एकीकृत मॉड्यूल प्रदान करता है:</p>
    <ul>
        <li><strong>TPRM (Third Party Risk Management)</strong> &mdash; अपने विक्रेताओं और आपूर्तिकर्ताओं को ट्रैक करें, मूल्यांकन करें और स्कोर करें। समझें कि प्रत्येक विक्रेता आपके संगठन के लिए कितना सुरक्षा जोखिम उत्पन्न करता है।</li>
        <li><strong>GRC (Governance, Risk &amp; Compliance)</strong> &mdash; अनुपालन फ्रेमवर्क (SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, और अधिक) प्रबंधित करें, एक एकल एकीकृत प्रश्नावली का उत्तर दें जो सभी फ्रेमवर्क को एक साथ कवर करती है, आंतरिक नियंत्रण ट्रैक करें, साक्ष्य अपलोड करें, नीतियाँ प्रबंधित करें और ऑडिट चलाएं।</li>
    </ul>
    <p>प्रशासकों के पास सिस्टम कॉन्फ़िगरेशन, उपयोगकर्ता प्रबंधन, एकीकरण और रखरखाव के लिए <strong>Admin Portal</strong> तक भी पहुंच है।</p>

    <div class="callout callout-success">
        <strong>मुख्य अवधारणा &mdash; एक मूल्यांकन, अनेक फ्रेमवर्क:</strong> GRC मॉड्यूल 14 सुरक्षा डोमेन में 146 प्रश्नों के साथ एक <em>एकीकृत मूल्यांकन प्रश्नावली</em> का उपयोग करता है। जब आप इन प्रश्नों का एक बार उत्तर देते हैं, तो प्लेटफ़ॉर्म स्वचालित रूप से प्रत्येक समर्थित फ्रेमवर्क (SOC 2, ISO 27001, PCI DSS, आदि) के विरुद्ध आपके अनुपालन प्रतिशत की गणना करता है &mdash; कोई डुप्लीकेट कार्य नहीं।
    </div>
</div>

<div class="doc-section" id="navigation">
    <h2>साइडबार नेविगेट करना</h2>
    <p>बायां साइडबार आपका प्राथमिक नेविगेशन टूल है। यह संकुचन योग्य मॉड्यूल और अनुभागों में व्यवस्थित है:</p>
    <ol class="steps">
        <li>साइडबार के शीर्ष पर आप अपनी कंपनी का लोगो और ब्रांडिंग टेक्स्ट देखते हैं।</li>
        <li>उसके नीचे दो संकुचन योग्य मॉड्यूल हेडर हैं: <span class="menu-label">TPRM Module</span> और <span class="menu-label">GRC Module</span>। किसी भी हेडर पर क्लिक करें उसे विस्तारित या संकुचित करने के लिए। आपका ब्राउज़र याद रखता है कि कौन से मॉड्यूल खुले हैं।</li>
        <li>प्रत्येक मॉड्यूल के अंदर, संकुचन योग्य <strong>अनुभाग</strong> हैं (जैसे, "Compliance", "Evidence &amp; Monitoring", "Assessment &amp; Audit")। किसी अनुभाग शीर्षक पर क्लिक करें उसे विस्तारित करने और अंदर के नेविगेशन लिंक देखने के लिए।</li>
        <li>साइडबार के नीचे आपको उपयोगिता लिंक मिलेंगे: <span class="menu-label">Dashboard</span>, <span class="menu-label">Profile</span>, <span class="menu-label">Documentation</span> (यह पृष्ठ), और <span class="menu-label">Administration</span> (केवल एडमिन)।</li>
    </ol>

    <h3>GRC मॉड्यूल साइडबार संरचना</h3>
    <p>जब आप <span class="menu-label">GRC Module</span> का विस्तार करते हैं, तो आप ये अनुभाग देखेंगे:</p>
    <table class="doc-table">
        <tr><th>अनुभाग</th><th>अंदर के पृष्ठ</th><th>इसमें क्या है</th></tr>
        <tr><td><strong>Compliance</strong></td><td>GRC Dashboard, Frameworks, Internal Controls, Framework Crosswalk</td><td>आपकी अनुपालन स्थिति अवलोकन, फ्रेमवर्क प्रबंधन, नियंत्रण लाइब्रेरी और क्रॉस-फ्रेमवर्क मैपिंग</td></tr>
        <tr><td><strong>Evidence &amp; Monitoring</strong></td><td>Evidence Library, Continuous Monitors</td><td>अनुपालन साक्ष्य अपलोड और प्रबंधित करें; स्वचालित अनुपालन जांच कॉन्फ़िगर करें</td></tr>
        <tr><td><strong>Policy Management</strong></td><td>Policies</td><td>संगठनात्मक नीतियाँ बनाएं, संस्करणबद्ध करें, अनुमोदित करें और प्रकाशित करें</td></tr>
        <tr><td><strong>Assessment &amp; Audit</strong></td><td>CSF Maturity Score, Assessment Questionnaire, Task Inbox, Audits, Findings, Risk Register</td><td>एकीकृत मूल्यांकन प्रश्नावली, परिपक्वता डैशबोर्ड, ऑडिट और जोखिम ट्रैकिंग</td></tr>
    </table>
</div>

<div class="doc-section" id="roles">
    <h2>उपयोगकर्ता भूमिकाएं &amp; अनुमतियाँ</h2>
    <p>उपयोगकर्ताओं को एक या अधिक <strong>ACL Groups</strong> में असाइन किया जाता है जो निर्धारित करते हैं कि वे क्या देख और कर सकते हैं। एक प्रशासक <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> &rarr; <span class="btn-label">Groups</span> बटन के माध्यम से समूह असाइन करता है।</p>
    <table class="doc-table">
        <tr><th>समूह</th><th>आप क्या कर सकते हैं</th></tr>
        <tr><td><strong>Administrator</strong></td><td>सभी चीज़ों तक पूर्ण पहुंच &mdash; सभी मॉड्यूल, एडमिन सेटिंग, उपयोगकर्ता प्रबंधन और सिस्टम कॉन्फ़िगरेशन</td></tr>
        <tr><td><strong>Cyber TPRM</strong></td><td>TPRM मॉड्यूल तक पूर्ण पहुंच &mdash; विक्रेता बनाएं/संपादित करें/हटाएं, मूल्यांकन चलाएं, FAIR विश्लेषण, स्कोरिंग</td></tr>
        <tr><td><strong>Cyber GRC</strong></td><td>GRC मॉड्यूल तक पूर्ण पहुंच &mdash; फ्रेमवर्क प्रबंधित करें, मूल्यांकन चलाएं, साक्ष्य अपलोड करें, नीतियाँ प्रबंधित करें, ऑडिट चलाएं, जोखिम प्रबंधित करें</td></tr>
        <tr><td><strong>GRC Contributors</strong></td><td>सीमित GRC पहुंच &mdash; असाइन किए गए कार्य पूर्ण करें, साक्ष्य प्रदान करें, असाइन किए गए मूल्यांकन प्रश्नों के उत्तर दें</td></tr>
        <tr><td><strong>Auditor</strong></td><td>TPRM और GRC दोनों मॉड्यूल तक <strong>केवल-पढ़ने योग्य पहुंच</strong> &mdash; सब कुछ देख सकते हैं, साक्ष्य डाउनलोड कर सकते हैं और रिपोर्ट बना सकते हैं, लेकिन बना, संपादित या हटा नहीं सकते</td></tr>
        <tr><td><strong>Procurement</strong></td><td>विक्रेता ऑनबोर्डिंग अनुरोध बनाएं और प्रबंधित करें, विक्रेता दस्तावेज़ अपलोड करें</td></tr>
        <tr><td><strong>Stakeholder</strong></td><td>अपने स्वयं के विक्रेता अनुरोध देखें और उन्हें असाइन किए गए कार्यों पर प्रतिक्रिया दें</td></tr>
        <tr><td><strong>Posture Management</strong> <span class="new-badge">2.6.2 में नया</span></td><td>केवल तब जब Grip कनेक्टेड हो: Shadow SaaS में उन कनेक्टेड SaaS टेनेंट के लिए <strong>पोस्चर प्रबंधन</strong> और <strong>ITDR</strong> देखें जो एक प्रशासक प्रदान करता है, और उनके निष्कर्षों के लिए छूट का <strong>अनुरोध</strong> करें। देखें <a href="#posture-management-role">Posture Management भूमिका</a>।</td></tr>
    </table>

    <div class="callout callout-info">
        <strong>साइडबार में GRC मॉड्यूल देखने के लिए:</strong> आपको <strong>Administrator</strong>, <strong>Cyber GRC</strong>, या <strong>Auditor</strong> समूह में होना चाहिए। यदि आप साइडबार में GRC Module नहीं देखते हैं, तो अपने प्रशासक से इनमें से किसी एक समूह में आपको जोड़ने के लिए कहें।
    </div>
</div>

<div class="doc-section" id="first-login">
    <h2>आपका पहला लॉगिन</h2>
    <ol class="steps">
        <li>अपना वेब ब्राउज़र खोलें और अपने प्लेटफ़ॉर्म URL पर जाएं (जैसे, <code>https://tprm.yourcompany.com</code>)।</li>
        <li>अपने प्रशासक द्वारा प्रदान किया गया <span class="field-label">Username</span> और <span class="field-label">Password</span> दर्ज करें।</li>
        <li>यदि आपके खाते के लिए दो-कारक प्रमाणीकरण (TOTP) सक्षम है, तो अपना प्रमाणीकरक ऐप (Google Authenticator, Microsoft Authenticator, आदि) खोलें और संकेत मिलने पर 6-अंकीय कोड दर्ज करें।</li>
        <li>आप <strong>Dashboard</strong> पर पहुंचेंगे। शीर्ष बार "Welcome, [Your Name]" दिखाता है जिसमें Admin (यदि आप प्रशासक हैं), Profile और Logout के लिंक हैं।</li>
        <li>बाएं साइडबार को देखें। यदि आप <strong>Cyber GRC</strong> या <strong>Administrator</strong> समूह में हैं, तो साइडबार में <span class="menu-label">GRC Module</span> दिखेगा। GRC नेविगेशन विस्तारित करने के लिए उस पर क्लिक करें।</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/dashboard.png" alt="The platform dashboard after logging in" loading="lazy">
        <figcaption><strong>डैशबोर्ड।</strong> साइन इन करने के बाद आप यहाँ पहुंचते हैं। शीर्ष बार (ऊपर दाईं ओर) में <strong>Admin</strong>, <strong>Profile</strong>, और <strong>Logout</strong> हैं। बायां साइडबार आपका मुख्य मेनू है।</figcaption>
    </figure>
</div>


<!-- ================================================================
     WHAT'S NEW IN 2.6.2
     ================================================================ -->
<div class="doc-section" id="whats-new">
    <h2>संस्करण 2.6.2 में क्या नया है</h2>
    <p>Version 2.6.2 <strong>विक्रेता ऑनबोर्डिंग, खरीद सहयोग, बहु-भाषा समर्थन, शैडो-SaaS खोज, जोखिम स्कोरिंग कॉन्फ़िगरेशन, परिपक्वता मॉडल अनुकूलन और वर्कफ़्लो स्वचालन</strong> पर केंद्रित कई सुविधाएं जोड़ता है। यदि आपने पहले के संस्करण का उपयोग किया है, तो यहाँ बताया गया है कि क्या नया है। प्रत्येक आइटम इस गाइड में बाद में उसके पूर्ण विवरण से लिंक करता है।</p>
    <table class="doc-table">
        <tr><th>नई सुविधा</th><th>यह क्या करती है</th><th>किसके लिए है</th></tr>
        <tr><td><strong><a href="#language">भाषा सेटिंग</a></strong></td><td>प्लेटफ़ॉर्म को 8 भाषाओं में उपयोग करें। प्रत्येक व्यक्ति अपनी भाषा चुनता है; एडमिन तय करते हैं कि कौन सी भाषाएं उपलब्ध हैं।</td><td>सभी</td></tr>
        <tr><td><strong><a href="#onboarding-workflow">Procurement Onboarding &amp; Vendor ID</a></strong></td><td>साइबर समीक्षा के लिए सबमिट करने से पहले एक विक्रेता को खरीद के माध्यम से ऑनबोर्ड किया जाना चाहिए और उसके पास एक वैध Vendor ID (VID) होनी चाहिए।</td><td>Procurement, Stakeholders</td></tr>
        <tr><td><strong><a href="#ai-review">विक्रेताओं के लिए AI Review</a></strong></td><td>उन विक्रेताओं के लिए एक समर्पित समीक्षा स्थिति जिनकी सेवाएं AI का उपयोग करती हैं, साथ ही "Force AI Review" क्रिया।</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#procurement-cyber-status">Procurement Cyber Status</a></strong></td><td>समीक्षाधीन विक्रेताओं को दिखाने वाला एक लाइव पृष्ठ, साइबर टीम द्वारा खरीद के साथ साझा किए गए अपडेट का चल रहा इतिहास, और एक साप्ताहिक ईमेल डाइजेस्ट।</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#shadow-saas-grip">Grip Shadow SaaS एकीकरण</a></strong></td><td>आपके संगठन में उपयोग किए जाने वाले SaaS ऐप्स स्वचालित रूप से खोजें और उन्हें Shadow SaaS सूची में लाएं।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#posture-management-role">Posture Management भूमिका (Grip)</a></strong></td><td>किसी उपयोगकर्ता को केवल चुने गए कनेक्टेड SaaS टेनेंट के लिए Shadow SaaS पोस्चर प्रबंधन और ITDR दें, छूट अनुरोधों को व्यवस्थापक स्वीकृत करता है।</td></tr>
        <tr><td><strong><a href="#shadow-saas-hero">Hero Shadow SaaS एकीकरण</a></strong></td><td>एक वैकल्पिक Shadow SaaS प्रदाता: HERO Security से विक्रेता और सुरक्षा समस्याएं खोजें और उन्हें उसी Shadow SaaS सूची में फीड करें। Grip और Hero परस्पर अनन्य हैं &mdash; एक या दूसरे का उपयोग करें।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#zscaler">Zscaler ब्लॉकिंग</a></strong></td><td>एक क्लिक से Zscaler में किसी अनुमोदित ऐप के वेब डोमेन को सीधे ब्लॉक करें।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-updates">इन-ऐप अपग्रेड</a></strong></td><td>अपनी रजिस्ट्री में नए संस्करण की जांच करें और Admin Portal के अंदर से अपग्रेड करें।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#question-types">Phone &amp; VAT प्रश्न प्रकार</a></strong></td><td>नए मूल्यांकन/ऑनबोर्डिंग फ़ील्ड प्रकार: एक फ़ोन नंबर जिसमें देश-कोड &amp; फ्लैग पिकर (स्वतः-स्वरूपित) है, और एक EU VAT नंबर जिसमें डबल एंट्री और आधिकारिक EU VIES सेवा के विरुद्ध मुफ्त लाइव सत्यापन है।</td><td>सभी</td></tr>
        <tr><td><strong><a href="#question-types">विक्रेता डेटा &amp; खोज सुधार</a></strong></td><td>प्रत्येक विक्रेता पर एक VAT नंबर स्टोर करें (विक्रेता पृष्ठ पर "Add VAT" शॉर्टकट के साथ दिखाया गया), क्विक सर्च में VAT नंबर से विक्रेता खोजें, और एक स्पष्ट Procurement-Onboarding स्कोरिंग बैनर।</td><td>Procurement, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-backup">बड़े डेटाबेस बैकअप</a></strong></td><td>बैकअप और रिस्टोर अब बिना टाइमआउट के मल्टी-गिगाबाइट डेटाबेस और बहुत बड़े रिकॉर्ड का समर्थन करते हैं।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#assessment-forms">मूल्यांकन फ़ॉर्म &amp; AI ऑटो-फ़िल</a></strong></td><td>एक मूल्यांकन को भरने योग्य PDF या Excel वर्कबुक के रूप में डाउनलोड करें, एक पूर्ण की गई फ़ाइल वापस आयात करें, और &mdash; एक AI प्रदाता के साथ &mdash; विक्रेता के वर्तमान प्रमाणपत्रों से उत्तर स्वतः-भरें।</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#tprm-action-plan">Vendor Action Plan</a></strong></td><td>नियत तिथियों, स्वामियों, ईमेल अलर्ट और स्थिति नोट के साथ किसी विक्रेता के विरुद्ध अनुवर्ती क्रियाएं शेड्यूल करें (संपर्क करें, मूल्यांकन भेजें, वार्षिक समीक्षा बाध्य करें)।</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#custom-onboarding">कस्टम ऑनबोर्डिंग फ़ील्ड &amp; Custom Data</a></strong></td><td>प्रति-भूमिका दृश्यता के साथ किसी विक्रेता पर अतिरिक्त, संगठन-विशिष्ट फ़ील्ड कैप्चर करें, उन्हें Custom Data टैब पर संपादित करें, और उन्हें CSV निर्यात और API में पढ़ें।</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#breach-alerts">Breach / Cyber Alerts</a></strong></td><td>एक आपूर्ति-श्रृंखला उल्लंघन फ़ीड (Grip घटनाओं सहित) जिसमें प्रभावित-उपयोगकर्ता ड्रिल-डाउन और बल्क acknowledge / false-positive / delete है।</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#admin-acl-groups">कस्टम एक्सेस-कंट्रोल समूह</a></strong></td><td>अपने स्वयं के ACL समूह बनाएं, किसी मौजूदा समूह से अनुमतियाँ क्लोन करें, और प्रति मॉड्यूल Read बनाम Read/Write सेट करें। शिप किए गए समूह सुरक्षित हैं।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-templates">Assessment Template Builder</a></strong></td><td>नए प्रश्न प्रकार (multi-select, phone, VAT), टेम्पलेट-संचालित प्रमाणपत्र निर्देश, प्रति-भूमिका फ़ील्ड गेटिंग, और निष्क्रिय टेम्पलेट डिफ़ॉल्ट रूप से छुपाए गए।</td><td>Admins, Cyber TPRM</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">अनुकूलनीय जोखिम स्कोरिंग</a></strong></td><td>जोखिम बैंड का नाम बदलें, स्कोर थ्रेशोल्ड समायोजित करें, कस्टम रंग चुनें, और अपने अनुमोदित जोखिम मैट्रिक्स के अनुसार सभी पाँच संभावना स्तरों, पाँच प्रभाव स्तरों और सात जोखिम श्रेणियों का नाम बदलें।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-risk-scoring">कॉन्फ़िगर करने योग्य परिपक्वता मॉडल (SSE-CMM / CMMI)</a></strong></td><td>4-स्तर या 5-स्तर की परिपक्वता स्केल चुनें, प्रत्येक स्तर का नाम बदलें, और एक-क्लिक SSE-CMM प्रीसेट लागू करें। जब सुविधा बंद हो तो डिफ़ॉल्ट 4-स्तर स्केल पूरी तरह अपरिवर्तित रहती है।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#workflow-rules">Workflow Rules</a></strong></td><td>विक्रेता के अनुमोदित होने पर मूल्यांकन और अन्य क्रियाएं स्वचालित रूप से ट्रिगर करें। शर्तें निर्धारित करें (हमेशा, टियर के अनुसार), एकाधिक लक्ष्य जोड़ें और बहु-चरण श्रृंखलाएं बनाएं।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#alternate-stakeholders">वैकल्पिक हितधारक</a></strong></td><td>किसी विक्रेता को प्राथमिक हितधारक के साथ एक बैकअप हितधारक असाइन करें। वैकल्पिक के पास प्राथमिक जैसी ही दृश्य और कार्य पहुँच होती है, लेकिन वह हितधारक पुनः असाइन नहीं कर सकता, विक्रेता को हैंड ऑफ नहीं कर सकता, या अन्य वैकल्पिकों का प्रबंधन नहीं कर सकता।</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#assessment-respondent">मूल्यांकन प्रत्युत्तरदाता</a></strong></td><td>प्रति-विक्रेता एक निर्दिष्ट प्रश्नावली प्रत्युत्तरदाता सेट करें जो मुख्य विक्रेता संपर्क के बजाय मूल्यांकन प्राप्त करता है। Custom Data टैब से कॉन्फ़िगर किया जाता है।</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#assessment-stakeholder-copy">हितधारक को मूल्यांकन भेजें</a></strong></td><td>मूल्यांकन भेजते समय असाइन किए गए हितधारक और वैकल्पिकों को भी CC करें, ताकि आंतरिक टीम को दृश्यता मिले।</td><td>Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#shadow-saas-requests">शैडो SaaS अनुरोध</a></strong></td><td>Shadow SaaS बर्खास्तगी औचित्य सीधे FairTPRM के भीतर सबमिट और समीक्षा करें। स्वीकृत/अस्वीकृत निर्णय Grip पर वापस सिंक होते हैं।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#shadow-saas-privacy-alerts">शैडो SaaS गोपनीयता अलर्ट</a></strong></td><td>जब किसी Shadow SaaS ऐप की AI-मूल्यांकित गोपनीयता जोखिम रेटिंग बढ़ती है तो ईमेल अधिसूचनाएं प्राप्त करें। किसी भी वृद्धि या केवल High तक बढ़ने पर अलर्ट करें।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#dashboard-modules">डैशबोर्ड मॉड्यूल</a></strong></td><td>प्रत्येक उपयोगकर्ता 10 उपलब्ध टाइल में से चुन सकता है (जोखिम अवलोकन, विक्रेता सारांश, मूल्यांकन स्थिति, अनुपालन, Shadow SaaS, Posture, कार्य, गतिविधि, FAIR, उल्लंघन)।</td><td>सभी</td></tr>
        <tr><td><strong><a href="#legal-ccpa">CCPA वेंडर</a></strong></td><td>कैलिफ़ोर्निया उपभोक्ता गोपनीयता अधिनियम (CCPA) के दायरे में आने वाले विक्रेताओं को खोजें, कानूनी समूह को ईमेल करें, CCPA प्रश्नावली भेजें और कमियों को ट्रैक करें।</td><td>Legal, Cyber TPRM, Admins</td></tr>
        <tr><td><strong><a href="#legal-contracts">अनुबंध (CLM)</a></strong></td><td>इनटेक से निष्पादित तक अनुबंध की स्थितियां, हर संस्करण बिल्कुल वैसा ही सुरक्षित, Word रेडलाइन, ट्रैक चेंजेस के बिना किए गए परिवर्तनों की पहचान, प्रतिपक्ष के संपादनों को स्वीकृत करना या उन पर आपत्ति करना, आंतरिक टिप्पणियां, वैकल्पिक AI समीक्षा, और छेड़छाड़-प्रकट लॉग।</td><td>Legal, Procurement</td></tr>
        <tr><td><strong><a href="#legal-contract-portal">प्रतिपक्ष के लिए सुरक्षित लिंक</a></strong></td><td>ईमेल किए गए कोड से सुरक्षित, समय-सीमित लिंक के माध्यम से अनुबंध का कोई संस्करण साझा करें; प्रतिपक्ष उसे डाउनलोड करता है, अपना उत्तर अपलोड करता है, आपको संदेश भेजता है या अपनी सहमति की पुष्टि करता है।</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-contract-signature">इलेक्ट्रॉनिक हस्ताक्षर</a></strong></td><td>लॉक किया गया संस्करण हस्ताक्षर के लिए भेजें: ईमेल किया गया कोड, सहमति, PDF खोलना, नाम टाइप करना; एक पूर्णता प्रमाणपत्र जोड़ा जाता है और PDF सील किया जाता है, साथ में एक वैकल्पिक विश्वसनीय टाइमस्टैम्प।</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-access">अनुबंध पहुंच नीति</a></strong></td><td>एक ही नीति तय करती है कि अनुबंधों को कौन पढ़ता है, उनकी समीक्षा करता है और उन्हें प्रबंधित करता है: Small team या Enterprise, नामित लोगों की पहुंच सूची वाले प्रतिबंधित अनुबंध, और कारण तथा दूसरे व्यक्ति की समीक्षा के साथ असाधारण पहुंच।</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-account-changes">खाता बदलने पर अनुबंध की ज़िम्मेदारियां</a></strong></td><td>जब कोई व्यक्ति निष्क्रिय किया जाता है, हटाया जाता है या कोई भूमिका खो देता है, तो उसके अनुमोदन, स्वामित्व और हस्ताक्षर कानूनी टीम की कतार में चले जाते हैं; कुछ भी अपने आप दोबारा नहीं सौंपा जाता।</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#legal-clm-approval-rules">अनुमोदन नियम और चरण</a></strong></td><td>अनुबंध के प्रकार और मूल्य के अनुसार नियम बताते हैं कि किसी संस्करण को हस्ताक्षर के लिए लॉक करने या भेजने से पहले, अधिकतम पांच क्रमबद्ध चरणों में, किसे अनुमोदन करना होगा।</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-execution-evidence">निष्पादन साक्ष्य और सुधार</a></strong></td><td>बाद में मिली हस्ताक्षरित प्रति दर्ज करें, कारण के साथ हस्ताक्षर के विवरण सुधारें, या दूसरे व्यक्ति की पुष्टि के साथ गलत रिकॉर्ड का विखंडन करें।</td><td>Legal</td></tr>
        <tr><td><strong><a href="#legal-clm-docusign">DocuSign कनेक्टर</a></strong></td><td>लॉक किया गया संस्करण अपने DocuSign खाते के माध्यम से भेजें; पूरा हुआ PDF लाया जाता है, जांचा जाता है और फ़ाइल किया जाता है, और अनुबंध निष्पादित हो जाता है।</td><td>Legal, Admins</td></tr>
        <tr><td><strong><a href="#admin-super-admin">सुपर-एडमिन स्तर</a></strong></td><td>केवल Super Admins अन्य एडमिन खाते बना, संपादित या हटा सकते हैं। Super Admin की पहचान: Super Admin फ्लैग या Administrator समूह सदस्यता।</td><td>Admins</td></tr>
        <tr><td><strong><a href="#admin-ai-costs">AI उपयोग और लागत</a></strong></td><td>प्लेटफ़ॉर्म द्वारा टोकन उपयोग ट्रैक करें, प्रति-प्लेटफ़ॉर्म लागत दरें दर्ज करें, और मासिक बजट सीमा सेट करें। सीमा पहुंचने पर AI सुविधाएं स्वचालित रूप से रुकती हैं।</td><td>Admins</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>मैं कैसे जानूं कि मैं किस संस्करण पर हूं?</strong> प्रशासक इंस्टॉल किए गए संस्करण को देखने के लिए <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Version</span> पर जा सकते हैं। यह गाइड <strong>v2.6.2</strong> का वर्णन करती है। देखें <a href="#admin-updates">प्लेटफ़ॉर्म अपडेट करना</a>।
    </div>
</div>

<div class="doc-section" id="language">
    <h2>अपनी भाषा बदलना <span class="new-badge">2.6.2 में नया</span></h2>
    <p>प्लेटफ़ॉर्म इंटरफ़ेस <strong>8 भाषाओं</strong> में प्रदर्शित किया जा सकता है। प्रत्येक व्यक्ति अपनी भाषा चुनता है &mdash; इसे बदलने से केवल <em>आपकी</em> स्क्रीन प्रभावित होती है, किसी और की नहीं। आपकी पसंद हर बार लॉग इन करने पर याद रखी जाती है।</p>

    <h3>उपलब्ध भाषाएं</h3>
    <table class="doc-table">
        <tr><th>भाषा</th><th>मेनू में दिखाया गया</th></tr>
        <tr><td>English</td><td>English</td></tr>
        <tr><td>Spanish</td><td>Espa&ntilde;ol</td></tr>
        <tr><td>Italian</td><td>Italiano</td></tr>
        <tr><td>Ukrainian</td><td>&#1059;&#1082;&#1088;&#1072;&#1111;&#1085;&#1089;&#1100;&#1082;&#1072;</td></tr>
        <tr><td>Chinese (Simplified)</td><td>&#20013;&#25991;&#65288;&#31616;&#20307;&#65289;</td></tr>
        <tr><td>Hindi</td><td>&#2361;&#2367;&#2344;&#2381;&#2342;&#2368;</td></tr>
        <tr><td>French</td><td>Fran&ccedil;ais</td></tr>
        <tr><td>Portuguese</td><td>Portugu&ecirc;s</td></tr>
    </table>
    <p class="callout callout-info" style="margin-top:0;"><strong>केवल वे भाषाएं जो आपके प्रशासक ने चालू की हैं, आपकी सूची में दिखाई देंगी।</strong> English हमेशा उपलब्ध है और इसे बंद नहीं किया जा सकता।</p>

    <h3>अपनी भाषा कैसे बदलें (चरण दर चरण)</h3>
    <ol class="steps">
        <li>किसी भी पृष्ठ के ऊपरी-दाएं कोने में <span class="menu-label">Profile</span> पर क्लिक करें।</li>
        <li>Profile पृष्ठ पर, <span class="field-label">Language Preference</span> कार्ड तक स्क्रॉल करें।</li>
        <li><span class="field-label">Language</span> ड्रॉप-डाउन पर क्लिक करें और अपनी भाषा चुनें। उस भाषा पर वापस जाने के लिए जो आपके प्रशासक ने सभी के लिए सेट की है, <strong>System default</strong> चुनें।</li>
        <li><span class="btn-label">Update Language</span> पर क्लिक करें। पृष्ठ रीलोड होता है और मेनू, बटन और लेबल अब आपकी चुनी हुई भाषा में दिखाई देते हैं।</li>
    </ol>
    <figure class="doc-figure narrow">
        <img src="app/docs/profile-language-card.png" alt="Language Preference card on the Profile page" loading="lazy">
        <figcaption><strong>Profile &rarr; Language Preference.</strong> एक भाषा चुनें और <strong>Update Language</strong> पर क्लिक करें। <em>System default</em> चुनने से आपकी व्यक्तिगत पसंद हट जाती है।</figcaption>
    </figure>

    <h3>प्रशासकों के लिए: कौन सी भाषाएं उपलब्ध हैं, यह चुनना</h3>
    <p>प्रशासक <strong>डिफ़ॉल्ट भाषा</strong> (नए उपयोगकर्ताओं के लिए और किसी के लॉग इन करने से पहले साइन-इन पृष्ठ के लिए उपयोग की जाती है) और कौन सी भाषाएं सभी को चुनने की अनुमति है, यह तय करते हैं।</p>
    <ol class="steps">
        <li><span class="menu-label">Admin</span> &rarr; <span class="menu-label">General</span> पर जाएं।</li>
        <li><span class="field-label">Default Language</span> ड्रॉप-डाउन खोजें और संगठन-व्यापी डिफ़ॉल्ट चुनें।</li>
        <li><span class="field-label">Enabled Languages</span> के अंतर्गत, उन भाषाओं को टिक करें जिन्हें आप उपलब्ध कराना चाहते हैं। (English हमेशा टिक किया हुआ है और इसे अक्षम नहीं किया जा सकता।)</li>
        <li><span class="btn-label">Save Configuration</span> पर क्लिक करें।</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-general-language.png" alt="Default Language and Enabled Languages settings in Admin General" loading="lazy">
        <figcaption><strong>Admin &rarr; General.</strong> <strong>Default Language</strong> सेट करें और <strong>Enabled Languages</strong> टिक करें जिनमें से उपयोगकर्ता चुन सकते हैं।</figcaption>
    </figure>

    <div class="callout callout-warning">
        <strong>जानने योग्य बात:</strong> इंटरफ़ेस वहाँ अनुवादित होता है जहाँ आपकी भाषा के लिए अनुवाद मौजूद है; एक स्ट्रिंग जिसका अभी तक अनुवाद नहीं हुआ है वह English पर वापस चली जाती है, इसलिए आपको कभी-कभी कोई English लेबल दिख सकता है। जो सामग्री आप या आपके विक्रेता टाइप करते हैं (विक्रेता नाम, नोट, अपलोड की गई फ़ाइल के नाम, मुक्त-पाठ उत्तर) वह हमेशा ठीक वैसे ही दिखाई जाती है जैसे दर्ज की गई थी। विक्रेता मूल्यांकन <em>प्रश्न</em> प्रदर्शन के लिए स्वचालित रूप से अनुवादित हो सकते हैं जब एक AI प्रदाता कॉन्फ़िगर किया गया हो (देखें <a href="#admin-ai">AI Integration</a>); उसके बिना वे उसी भाषा में रहते हैं जिसमें वे लिखे गए थे। संग्रहीत उत्तर मान हमेशा English में रहते हैं ताकि सभी भाषाओं में स्कोरिंग और रिपोर्ट सुसंगत बनी रहें।
    </div>
</div>


<!-- ================================================================
     PHONE & VAT QUESTION TYPES + VENDOR DATA IMPROVEMENTS
     ================================================================ -->
<div class="doc-section" id="question-types">
    <h2>Phone &amp; VAT प्रश्न प्रकार <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>Template Builder</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Assessment Templates</span>) में दो नए प्रश्न प्रकार जोड़े गए हैं जो संपर्क और कर विवरण को एक स्वच्छ, सुसंगत प्रारूप में कैप्चर करते हैं। इन्हें किसी भी मूल्यांकन या ऑनबोर्डिंग टेम्पलेट पर उपयोग किया जा सकता है, और अन्य प्रश्नों की तरह इन्हें एक विक्रेता फ़ील्ड से मैप किया जा सकता है ताकि उत्तर विक्रेता रिकॉर्ड पर जाए।</p>

    <h3>Phone</h3>
    <p><strong>Phone</strong> प्रकार नंबर बॉक्स के बगल में एक फ्लैग और डायलिंग कोड के साथ एक देश चयनकर्ता दिखाता है। United States पहले सूचीबद्ध है; बाकी सभी देश वर्णानुक्रम में आते हैं। व्यक्ति जो भी प्रारूप टाइप करे &mdash; <code>314-444-5544</code>, <code>(314)&nbsp;444-5544</code> या <code>3144445544</code> &mdash; नंबर एक समान अंतरराष्ट्रीय प्रारूप में संग्रहीत किया जाता है (उदाहरण के लिए, US ध्वज चुनकर <code>3144445544</code> टाइप करने पर <code>+13144445544</code> स्टोर होता है)। डिफ़ॉल्ट Vendor Onboarding Request फ़ॉर्म अब प्राथमिक संपर्क के फ़ोन नंबर के लिए इस प्रकार का उपयोग करता है, और मूल्यांकन <strong>attestation</strong> फ़ोन फ़ील्ड भी इसका उपयोग करती है।</p>

    <h3>VAT (EU VAT नंबर)</h3>
    <p><strong>VAT</strong> प्रकार European VAT नंबर के लिए है। टाइपो से बचाने के लिए इसे <strong>दो बार दर्ज</strong> करना होगा, और सहेजने से पहले दोनों प्रविष्टियाँ मेल खानी चाहिए। नंबर एक सुसंगत रूप में संग्रहीत किया जाता है (अपरकेस, बिना रिक्त स्थान या विराम चिह्न &mdash; उदाहरण के लिए <code>DE123456789</code>)।</p>
    <ul>
        <li><strong>मुफ्त लाइव सत्यापन।</strong> जब आप टाइप करना समाप्त करते हैं, तो प्लेटफ़ॉर्म आधिकारिक <strong>EU VIES</strong> सेवा (यूरोपीय आयोग की VAT Information Exchange System) के विरुद्ध नंबर की जांच करता है। VIES मुफ्त है, किसी खाते की आवश्यकता नहीं है, और प्रत्येक सदस्य राज्य की लाइव रजिस्ट्री को दर्शाता है।</li>
        <li><strong>सलाहकार, कभी ब्लॉक करने वाला नहीं।</strong> यदि VIES नंबर की पुष्टि नहीं कर सकता, तो भी इसे सहेजा जाता है &mdash; एक सूचना बस आपको इसे दोबारा जांचने के लिए कहती है। यदि VIES क्षणिक रूप से धीमा है या किसी देश की रजिस्ट्री अस्थायी रूप से अनुपलब्ध है, तो नंबर सहेजा जाता है और आपको बाद में इसे सत्यापित करने के लिए कहा जाता है।</li>
        <li><strong>मांग पर विवरण।</strong> जब VIES किसी नंबर की पुष्टि करता है, तो उसके बगल में एक सूचना (&#9432;) बटन दिखाई देता है। इस पर क्लिक करने से VIES द्वारा लौटाए गए पंजीकृत कंपनी नाम और पता दिखाने वाला एक पैनल खुलता है।</li>
    </ul>
    <div class="callout callout-info">
        <strong>VAT को विक्रेता रिकॉर्ड से मैप करना।</strong> एक समर्पित <code>vat_number</code> फ़ील्ड उपलब्ध है, इसलिए उससे मैप किया गया VAT प्रश्न विक्रेता पर मान संग्रहीत करता है। जब आप Template Builder में VAT प्रश्न प्रकार चुनते हैं, तो यह मैपिंग आपके लिए स्वचालित रूप से चुनी जाती है।
    </div>

    <h3>विक्रेता पृष्ठ पर VAT</h3>
    <p>विक्रेता का VAT नंबर विक्रेता ऑनबोर्डिंग पृष्ठ पर <strong>Vendor Information</strong> कार्ड में दिखाया गया है। यदि कोई VAT फ़ाइल पर नहीं है, तो एक <strong>&ldquo;+ Add VAT&rdquo;</strong> बटन दिखाई देता है जो सीधे VAT फ़ील्ड पर फोकस के साथ संपादन मोड में जाता है।</p>

    <h3>VAT नंबर से विक्रेता खोजना</h3>
    <p>प्लेटफ़ॉर्म के ऊपरी-दाएं में <strong>quick search</strong> बॉक्स अब विक्रेता नाम, डोमेन और स्टेकहोल्डर के साथ-साथ VAT नंबर पर भी मेल खाता है। किसी विक्रेता के अपने नाम, डोमेन या VAT नंबर पर सीधे मेल हमेशा पहले दिखाए जाते हैं।</p>

    <h2>Procurement Onboarding स्कोरिंग बैनर <span class="new-badge">2.6.2 में नया</span></h2>
    <p>जब किसी विक्रेता की <strong>Procurement Onboarding</strong> स्थिति <strong>No</strong> पर सेट होती है, तो एक बैनर अब स्पष्ट करता है कि <em>जब तक विक्रेता Procurement Onboarding पूरा नहीं करता, स्वचालित विक्रेता स्कोरिंग अक्षम है</em>। यह विक्रेता ऑनबोर्डिंग पृष्ठ और संबंधित मूल्यांकन प्रश्न के नीचे दोनों जगह दिखाई देता है, और उत्तर बदलने के साथ तुरंत अपडेट होता है।</p>

    <h2>मूल्यांकन सबमिट करना: पहले आवश्यक फ़ील्ड जांची जाती हैं <span class="new-badge">2.6.2 में नया</span></h2>
    <p>जब कोई विक्रेता मूल्यांकन पर <strong>Submit</strong> पर क्लिक करता है, तो प्लेटफ़ॉर्म अब जमाकर्ता के attestation विवरण मांगने से <em>पहले</em> यह जांचता है कि हर आवश्यक प्रश्न का उत्तर दिया गया है। पहले एक गायब उत्तर केवल attestation भरने के बाद रिपोर्ट किया जाता था, जिससे उसे दोबारा भरना पड़ता था।</p>
</div>

<!-- ================================================================
     LARGE DATABASE BACKUPS
     ================================================================ -->
<div class="doc-section" id="admin-backup">
    <h2>बड़े डेटाबेस बैकअप &amp; रिस्टोर <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>केवल सुपर एडमिनिस्ट्रेटर ही यह पेज खोल सकता है।</strong></p>
    <p>बैकअप और रिस्टोर (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Backup</span>) अब टाइमआउट या मेमोरी समाप्त हुए बिना <strong>मल्टी-गिगाबाइट डेटाबेस</strong> और <strong>1&nbsp;GB</strong> के करीब पहुंचने वाले व्यक्तिगत रिकॉर्ड को संभालते हैं। पर्दे के पीछे डेटाबेस पैकेट सीमा, नेटवर्क टाइमआउट, अपलोड आकार और अनुरोध समय सीमाएं सभी को बहुत बड़े डेटा को समायोजित करने के लिए बढ़ाया गया था।</p>
    <div class="callout callout-info">
        <strong>बहुत बड़े डेटाबेस के लिए:</strong> मल्टी-गिगाबाइट फ़ाइल का बैकअप या रिस्टोर कुछ समय ले सकता है &mdash; जब तक यह समाप्त न हो, पृष्ठ खुला रखें। अत्यधिक बड़े डेटासेट (दसियों गिगाबाइट) सर्वर कमांड लाइन से रिस्टोर करना सबसे अच्छा है।
    </div>
</div>


<!-- ================================================================
     GRC MODULE - COMPREHENSIVE DOCUMENTATION
     ================================================================ -->
<div class="doc-section" id="grc-overview">
    <h2>GRC मॉड्यूल: Governance, Risk &amp; Compliance क्या है?</h2>
    <p><strong>GRC</strong> का अर्थ है <strong>Governance, Risk, and Compliance</strong>। यह यह सुनिश्चित करने की प्रथा है कि आपका संगठन नियामक आवश्यकताओं को पूरा करता है, सुरक्षा सर्वोत्तम प्रथाओं का पालन करता है, जोखिम प्रबंधित करता है और लेखापरीक्षकों और नियामकों को अनुपालन साबित कर सकता है।</p>

    <p>GRC मॉड्यूल आपकी मदद करता है:</p>
    <ul>
        <li><strong>अपनी सुरक्षा परिपक्वता का मूल्यांकन करें</strong> एक एकल एकीकृत प्रश्नावली का उपयोग करके जो एक साथ एकाधिक अनुपालन फ्रेमवर्क से मैप होती है</li>
        <li>SOC 2, ISO 27001, PCI DSS, NIST CSF, CMMC, HIPAA, CIS Controls, और अधिक के विरुद्ध <strong>अनुपालन ट्रैक करें</strong></li>
        <li><strong>आंतरिक नियंत्रण प्रबंधित करें</strong> &mdash; उन सुरक्षा उपायों को दस्तावेज़ीकृत करें जो आपके संगठन ने लागू किए हैं</li>
        <li><strong>साक्ष्य एकत्र और संग्रहीत करें</strong> &mdash; स्क्रीनशॉट, कॉन्फ़िगरेशन निर्यात, नीति दस्तावेज़ और प्रमाणपत्र अपलोड करें जो अनुपालन साबित करते हैं</li>
        <li><strong>नीतियाँ प्रबंधित करें</strong> &mdash; संगठनात्मक सुरक्षा नीतियाँ बनाएं, संस्करणबद्ध करें, अनुमोदित करें और प्रकाशित करें</li>
        <li><strong>ऑडिट चलाएं</strong> &mdash; ऑडिट योजना बनाएं, निष्कर्ष रिकॉर्ड करें, उपचार असाइन करें और बंद करने को ट्रैक करें</li>
        <li><strong>जोखिम ट्रैक करें</strong> &mdash; संभावना/प्रभाव स्कोरिंग और उपचार योजनाओं के साथ एक जोखिम रजिस्टर बनाए रखें</li>
        <li><strong>निरंतर निगरानी करें</strong> &mdash; एक शेड्यूल पर अनुपालन नियंत्रण सत्यापित करने वाली स्वचालित जांच सेट करें</li>
    </ul>

    <div class="callout callout-warning">
        <strong>महत्वपूर्ण अवधारणा &mdash; एकीकृत प्रश्न:</strong> प्लेटफ़ॉर्म में <strong>14 सुरक्षा डोमेन</strong> (Governance, Identity &amp; Access Management, Data Security, Network Security, आदि) में व्यवस्थित <strong>146 एकीकृत सुरक्षा प्रश्न</strong> हैं। प्रत्येक प्रश्न एकाधिक अनुपालन फ्रेमवर्क में विशिष्ट आवश्यकताओं के लिए पूर्व-मैप है। जब आप एक बार प्रश्न का उत्तर देते हैं, तो उत्तर स्वचालित रूप से उस प्रश्न से मैप किए गए हर फ्रेमवर्क पर लागू होता है। यह SOC 2, ISO 27001, और PCI DSS के लिए अलग से एक ही प्रश्न का उत्तर देने की आवश्यकता को समाप्त करता है।
    </div>
</div>


<div class="doc-section" id="grc-getting-started">
    <h2>GRC के साथ शुरुआत &mdash; त्वरित प्रारंभ मार्गदर्शिका</h2>
    <p>यदि आप GRC मॉड्यूल में बिल्कुल नए हैं, तो इन चरणों का क्रम में पालन करें। अंत तक, आपके पास सभी फ्रेमवर्क में स्कोर के साथ एक पूर्ण अनुपालन मूल्यांकन होगा।</p>

    <div class="callout callout-info">
        <strong>पूर्वापेक्षाएं:</strong><br>
        &bull; आपको <strong>Administrator</strong> या <strong>Cyber GRC</strong> समूह में एक उपयोगकर्ता के रूप में लॉग इन होना चाहिए<br>
        &bull; आपको बाएं साइडबार में <span class="menu-label">GRC Module</span> देखने में सक्षम होना चाहिए<br>
        &bull; यदि आप इसे नहीं देखते हैं, तो अपने प्रशासक से आपको Cyber GRC समूह में असाइन करने के लिए कहें (Admin &rarr; Users &rarr; अपने नाम के बगल में Groups बटन पर क्लिक करें &rarr; "Cyber GRC" चेक करें &rarr; Save)
    </div>

    <p>अनुशंसित वर्कफ़्लो है:</p>
    <ol>
        <li><strong>एक मूल्यांकन बनाएं</strong> &mdash; यह आपकी अनुपालन समीक्षा का दायरा और उद्देश्य परिभाषित करता है</li>
        <li><strong>प्रश्नों के उत्तर दें</strong> &mdash; 146 एकीकृत प्रश्नों के माध्यम से काम करें, प्रत्येक के लिए अपनी परिपक्वता स्तर रेट करें</li>
        <li><strong>साक्ष्य अपलोड करें</strong> &mdash; दस्तावेज़, स्क्रीनशॉट और फ़ाइलें संलग्न करें जो आपके उत्तर साबित करती हैं</li>
        <li><strong>अपने स्कोर देखें</strong> &mdash; Frameworks पृष्ठ पर अपने अनुपालन प्रतिशत जांचें</li>
        <li><strong>रिपोर्ट बनाएं</strong> &mdash; लेखापरीक्षकों के लिए विस्तृत प्रति-फ्रेमवर्क अनुपालन रिपोर्ट बनाएं</li>
    </ol>
    <p>प्रत्येक चरण नीचे विस्तार से समझाया गया है।</p>
</div>


<div class="doc-section" id="grc-step1">
    <h2>चरण 1: अपना पहला मूल्यांकन बनाएं</h2>
    <p>एक <strong>Assessment</strong> आपके संगठन की एक अनुपालन समीक्षा है। यह एक समय-बिंदु मूल्यांकन का प्रतिनिधित्व करता है जहां आप सुरक्षा प्रश्नों के उत्तर देते हैं, परिपक्वता रेटिंग रिकॉर्ड करते हैं और साक्ष्य एकत्र करते हैं। इसे एक "अनुपालन स्नैपशॉट" के रूप में सोचें।</p>

    <h3>नया मूल्यांकन कैसे बनाएं</h3>
    <ol class="steps">
        <li>बाएं साइडबार में, इसे विस्तारित करने के लिए <span class="menu-label">GRC Module</span> पर क्लिक करें।</li>
        <li>इसे विस्तारित करने के लिए <span class="menu-label">Assessment &amp; Audit</span> अनुभाग पर क्लिक करें।</li>
        <li><span class="menu-label">Assessment Questionnaire</span> पर क्लिक करें। यह मुख्य मूल्यांकन पृष्ठ खोलता है।</li>
        <li>पृष्ठ के शीर्ष पर, आपको एक <span class="btn-label">+ New Assessment</span> बटन दिखाई देगा। उस पर क्लिक करें।</li>
        <li>एक फ़ॉर्म दिखाई देगा। निम्नलिखित फ़ील्ड भरें:
            <ul>
                <li><span class="field-label">Title</span> &mdash; अपने मूल्यांकन को एक वर्णनात्मक नाम दें। उदाहरण: <code>2026 Annual Security Assessment - ACME Corp</code></li>
                <li><span class="field-label">Assessment Type</span> &mdash; मूल्यांकन का प्रकार चुनें:
                    <ul>
                        <li><strong>Initial</strong> &mdash; आपका पहला-कभी मूल्यांकन (नए उपयोगकर्ताओं के लिए अनुशंसित)</li>
                        <li><strong>Periodic</strong> &mdash; एक नियमित आवर्ती मूल्यांकन (जैसे, वार्षिक समीक्षा)</li>
                        <li><strong>Targeted</strong> &mdash; किसी विशिष्ट क्षेत्र पर केंद्रित मूल्यांकन</li>
                        <li><strong>Pre-Audit</strong> &mdash; एक औपचारिक ऑडिट से पहले तैयारी</li>
                        <li><strong>Certification</strong> &mdash; प्रमाणन उद्देश्यों के लिए मूल्यांकन (जैसे, SOC 2 Type II)</li>
                    </ul>
                </li>
                <li><span class="field-label">Scope</span> &mdash; संगठनात्मक दायरा चुनें या वर्णन करें। यह परिभाषित करता है कि आपके संगठन का कौन सा हिस्सा मूल्यांकन किया जा रहा है (जैसे, "All IT systems" या "Cloud Infrastructure")।</li>
                <li><span class="field-label">Lead Auditor</span> &mdash; इस मूल्यांकन का नेतृत्व करने वाले व्यक्ति को चुनें। ड्रॉपडाउन केवल Administrator या Cyber GRC समूहों के उपयोगकर्ता दिखाता है।</li>
                <li><span class="field-label">Planned Start Date</span> &mdash; जब आप मूल्यांकन शुरू करने की योजना बनाते हैं।</li>
                <li><span class="field-label">Planned End Date</span> &mdash; आपकी लक्ष्य पूर्णता तिथि।</li>
            </ul>
        </li>
        <li><span class="btn-label">Create Assessment</span> पर क्लिक करें।</li>
        <li>आपका नया मूल्यांकन <span class="status-label">Draft</span> स्थिति में बनाया गया है। आप अब प्रश्नों के उत्तर देना शुरू कर सकते हैं।</li>
    </ol>

    <div class="example-box">
        <strong>उदाहरण:</strong> आप अपने संगठन की पहली वार्षिक सुरक्षा समीक्षा आयोजित कर रहे हैं।<br><br>
        &bull; Title: <code>2026 Annual Security Assessment</code><br>
        &bull; Type: <code>Initial</code><br>
        &bull; Scope: <code>All Corporate IT Systems</code><br>
        &bull; Lead Auditor: <code>Jane Smith</code><br>
        &bull; Start Date: <code>March 1, 2026</code><br>
        &bull; End Date: <code>April 30, 2026</code>
    </div>

    <h3>मूल्यांकन स्थितियाँ</h3>
    <table class="doc-table">
        <tr><th>स्थिति</th><th>अर्थ</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>मूल्यांकन बनाया गया है लेकिन काम अभी शुरू नहीं हुआ है। प्रश्नों के उत्तर दिए जा सकते हैं।</td></tr>
        <tr><td><span class="status-label">In Progress</span></td><td>सक्रिय मूल्यांकन &mdash; टीम के सदस्य प्रश्नों के उत्तर दे रहे हैं और साक्ष्य अपलोड कर रहे हैं।</td></tr>
        <tr><td><span class="status-label">Under Review</span></td><td>सभी प्रश्नों के उत्तर दिए गए &mdash; एक प्रमुख लेखापरीक्षक या सत्यापनकर्ता प्रतिक्रियाओं की समीक्षा कर रहा है।</td></tr>
        <tr><td><span class="status-label">Completed</span></td><td>मूल्यांकन समाप्त और अंतिम रूप दिया गया है। प्रतिक्रियाएं लॉक हैं।</td></tr>
        <tr><td><span class="status-label">Archived</span></td><td>रिकॉर्ड के लिए रखा गया ऐतिहासिक मूल्यांकन। अब सक्रिय नहीं।</td></tr>
    </table>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment.png" alt="Assessment list on the Assessment Questionnaire page" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Assessment Questionnaire.</strong> प्रत्येक मूल्यांकन अपने संदर्भ, शीर्षक, प्रकार, स्थिति, प्रमुख लेखापरीक्षक, वर्तमान CSF स्कोर और अनुपालन %, और नियोजित तिथि के साथ सूचीबद्ध है। एक शुरू करने के लिए <span class="btn-label">+ New Assessment</span> का उपयोग करें, या किसी मौजूदा को जारी रखने के लिए <span class="btn-label">Open</span> का उपयोग करें। शीर्ष पर स्थिति टैब सूची को फ़िल्टर करते हैं।</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step2">
    <h2>चरण 2: मूल्यांकन प्रश्नों के उत्तर दें</h2>
    <p>एक बार जब आप मूल्यांकन बना लेते हैं, तो आपको 146 एकीकृत सुरक्षा प्रश्नों के उत्तर देने होंगे। प्रत्येक प्रश्न 14 सुरक्षा डोमेन में से एक से संबंधित है।</p>

    <h3>14 सुरक्षा डोमेन</h3>
    <table class="doc-table">
        <tr><th>कोड</th><th>डोमेन नाम</th><th>प्रश्न</th><th>यह क्या कवर करता है</th></tr>
        <tr><td><code>GOV</code></td><td>Governance &amp; Leadership</td><td>12</td><td>सुरक्षा कार्यक्रम नेतृत्व, रणनीति, बजट, बोर्ड रिपोर्टिंग</td></tr>
        <tr><td><code>IAM</code></td><td>Identity &amp; Access Management</td><td>14</td><td>उपयोगकर्ता खाते, प्रमाणीकरण, पहुंच नियंत्रण, विशेषाधिकृत पहुंच</td></tr>
        <tr><td><code>DSP</code></td><td>Data Security &amp; Privacy</td><td>12</td><td>डेटा वर्गीकरण, एन्क्रिप्शन, गोपनीयता, डेटा हानि निवारण</td></tr>
        <tr><td><code>EPS</code></td><td>Endpoint &amp; Platform Security</td><td>10</td><td>लैपटॉप, सर्वर, मोबाइल डिवाइस, पैचिंग, EDR</td></tr>
        <tr><td><code>NET</code></td><td>Network Security</td><td>11</td><td>फ़ायरवॉल, सेगमेंटेशन, VPN, DNS सुरक्षा, Wi-Fi</td></tr>
        <tr><td><code>APS</code></td><td>Application Security</td><td>10</td><td>सुरक्षित विकास, कोड समीक्षा, API सुरक्षा, WAF</td></tr>
        <tr><td><code>OPS</code></td><td>Security Operations</td><td>12</td><td>SIEM, लॉगिंग, निगरानी, भेद्यता स्कैनिंग, SOC</td></tr>
        <tr><td><code>INC</code></td><td>Incident Management</td><td>10</td><td>घटना प्रतिक्रिया योजनाएं, टेबलटॉप अभ्यास, उल्लंघन अधिसूचना</td></tr>
        <tr><td><code>SCM</code></td><td>Supply Chain &amp; Third Party</td><td>10</td><td>विक्रेता प्रबंधन, आपूर्ति श्रृंखला जोखिम, अनुबंध</td></tr>
        <tr><td><code>PHY</code></td><td>Physical &amp; Environmental</td><td>8</td><td>डेटा केंद्र, बैज पहुंच, CCTV, पर्यावरणीय नियंत्रण</td></tr>
        <tr><td><code>HRS</code></td><td>Human Resources Security</td><td>10</td><td>पृष्ठभूमि जांच, सुरक्षा प्रशिक्षण, समाप्ति प्रक्रियाएं</td></tr>
        <tr><td><code>BCP</code></td><td>Business Continuity</td><td>10</td><td>बैकअप, आपदा पुनर्प्राप्ति, BCP परीक्षण, RTO/RPO</td></tr>
        <tr><td><code>CRY</code></td><td>Cryptography &amp; Key Management</td><td>8</td><td>एन्क्रिप्शन मानक, कुंजी रोटेशन, प्रमाणपत्र प्रबंधन</td></tr>
        <tr><td><code>CMP</code></td><td>Compliance &amp; Assurance</td><td>9</td><td>नियामक अनुपालन, आंतरिक ऑडिट, बाहरी ऑडिट तत्परता</td></tr>
    </table>

    <h3>प्रश्नों के उत्तर कैसे दें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Assessment Questionnaire</span> पर जाएं।</li>
        <li>यदि आपके पास एकाधिक मूल्यांकन हैं, तो पृष्ठ के शीर्ष पर ड्रॉपडाउन से सही एक चुनें।</li>
        <li>आपको 14 सुरक्षा डोमेन सूचीबद्ध दिखाई देंगे। किसी डोमेन नाम पर क्लिक करें (जैसे, <strong>GOV - Governance &amp; Leadership</strong>) उसे विस्तारित करने और उसके प्रश्न देखने के लिए।</li>
        <li>प्रत्येक प्रश्न के लिए, आपको दो जानकारी प्रदान करनी होगी:
            <ul>
                <li><span class="field-label">Maturity Rating</span> &mdash; इस नियंत्रण का आपके संगठन का कार्यान्वयन कितना परिपक्व है? स्केल डिफ़ॉल्ट रूप से 1&ndash;4 है, या 1&ndash;5 जब कस्टम परिपक्वता मॉडल कॉन्फ़िगर किया गया हो (देखें <a href="#admin-risk-scoring">कॉन्फ़िगर करने योग्य परिपक्वता मॉडल</a>)। डिफ़ॉल्ट स्तर लेबल:
                    <ul>
                        <li><strong>1 &mdash; Initial/Ad Hoc:</strong> कोई औपचारिक प्रक्रिया नहीं। असंगत रूप से या बिल्कुल नहीं किया गया।</li>
                        <li><strong>2 &mdash; Developing:</strong> कुछ प्रक्रियाएं मौजूद हैं लेकिन लगातार पालन नहीं किया जाता। आंशिक रूप से दस्तावेज़ीकृत।</li>
                        <li><strong>3 &mdash; Defined:</strong> औपचारिक, दस्तावेज़ीकृत प्रक्रियाएं मौजूद हैं और लगातार पालन की जाती हैं।</li>
                        <li><strong>4 &mdash; Managed/Optimized:</strong> प्रक्रियाएं मापी जाती हैं, निगरानी की जाती हैं और लगातार सुधारी जाती हैं।</li>
                    </ul>
                </li>
                <li><span class="field-label">Conformity Status</span> &mdash; इस प्रश्न के लिए आपकी अनुपालन स्थिति:
                    <ul>
                        <li><strong>Conforming</strong> &mdash; पूरी तरह से लागू और आवश्यकता को पूरा करता है</li>
                        <li><strong>Partial</strong> &mdash; आंशिक रूप से लागू; कुछ अंतराल बने हुए हैं</li>
                        <li><strong>Non-Conforming</strong> &mdash; लागू नहीं किया गया या आवश्यकता को पूरा नहीं करता</li>
                        <li><strong>Not Applicable</strong> &mdash; यह प्रश्न आपके संगठन पर लागू नहीं होता</li>
                    </ul>
                </li>
            </ul>
        </li>
        <li>वैकल्पिक रूप से, अपने उत्तर की व्याख्या करने के लिए <span class="field-label">Notes</span> जोड़ें। यह अत्यधिक अनुशंसित है &mdash; लेखापरीक्षक आपका तर्क देखना चाहेंगे।</li>
        <li>आपकी प्रतिक्रियाएं काम करते समय <strong>स्वतः-सहेजी</strong> जाती हैं। आपको सहेजें बटन क्लिक करने की आवश्यकता नहीं है।</li>
        <li>सभी 14 डोमेन में प्रश्नों के उत्तर देते रहें। आपको एक सत्र में सब कुछ पूरा करने की आवश्यकता नहीं है &mdash; जारी रखने के लिए कभी भी वापस आएं।</li>
    </ol>

    <div class="callout callout-info">
        <strong>सुझाव &mdash; परिपक्वता अनुरूपता को प्रेरित करती है:</strong> जब आप परिपक्वता रेटिंग सेट करते हैं, तो सिस्टम स्वचालित रूप से अनुरूपता स्थिति प्राप्त कर सकता है: Maturity 3-4 = Conforming, Maturity 2 = Partial, Maturity 1 = Non-Conforming। आप इसे आवश्यकतानुसार ओवरराइड कर सकते हैं।
    </div>

    <div class="callout callout-warning">
        <strong>महत्वपूर्ण:</strong> आप जिस प्रश्न का उत्तर देते हैं वह एकाधिक फ्रेमवर्क में आवश्यकताओं से मैप होता है। उदाहरण के लिए, "Multi-Factor Authentication" (IAM डोमेन में) के बारे में एक प्रश्न का उत्तर देने से एक साथ SOC 2, ISO 27001, PCI DSS, NIST CSF और CMMC के लिए आपके अनुपालन स्कोर अपडेट होते हैं। आपको कभी भी एक ही अवधारणा का दो बार उत्तर देने की आवश्यकता नहीं है।
    </div>
    <figure class="doc-figure">
        <img src="app/docs/grc-assessment-questions.png" alt="Answering questions in the assessment questionnaire" loading="lazy">
        <figcaption><strong>प्रश्नावली का उत्तर देना।</strong> हेडर काम करते समय <em>Progress</em>, लाइव <em>CSF Maturity</em>, और <em>Compliance</em> ट्रैक करता है। डोमेन टैब (GOV, IAM, DSP, &hellip;) प्रत्येक उस डोमेन का वर्तमान स्कोर दिखाता है; उसके प्रश्नों पर जाने के लिए एक पर क्लिक करें। प्रत्येक प्रश्न के लिए आप एक <strong>Maturity</strong> रेटिंग (डिफ़ॉल्ट रूप से 1&ndash;4, या कॉन्फ़िगर की गई कस्टम स्केल के साथ 1&ndash;5) और एक <strong>Conformity</strong> स्थिति सेट करते हैं &mdash; उत्तर स्वतः-सहेजे जाते हैं। जो बचा है उसे खोजने के लिए <span class="btn-label">Show Unanswered Questions</span> उपयोग करें।</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-step3">
    <h2>चरण 3: साक्ष्य अपलोड करें</h2>
    <p>साक्ष्य साबित करता है कि आपके उत्तर सटीक हैं। लेखापरीक्षक प्रत्येक अनुपालन दावे के लिए साक्ष्य देखने की उम्मीद करेंगे। साक्ष्य में स्क्रीनशॉट, कॉन्फ़िगरेशन निर्यात, नीति दस्तावेज़, ऑडिट लॉग, प्रमाणपत्र और अधिक शामिल हो सकते हैं।</p>

    <h3>मूल्यांकन के दौरान साक्ष्य कैसे अपलोड करें</h3>
    <ol class="steps">
        <li><span class="menu-label">Assessment Questionnaire</span> में एक प्रश्न का उत्तर देते समय, प्रश्न प्रतिक्रिया क्षेत्र के नीचे <strong>Evidence</strong> अनुभाग देखें।</li>
        <li><span class="btn-label">Upload Evidence</span> या अटैचमेंट आइकन पर क्लिक करें।</li>
        <li>अपने कंप्यूटर से एक फ़ाइल चुनें। समर्थित प्रकारों में PDF, छवियां (PNG, JPG), Word दस्तावेज़, Excel स्प्रेडशीट और टेक्स्ट फ़ाइलें शामिल हैं।</li>
        <li>साक्ष्य को एक वर्णनात्मक <span class="field-label">Title</span> दें (जैसे, "MFA Configuration Screenshot - Okta Admin Console")।</li>
        <li>साक्ष्य स्वचालित रूप से वर्तमान मूल्यांकन प्रश्न से लिंक होता है।</li>
        <li>आप प्रति प्रश्न एकाधिक साक्ष्य फ़ाइलें अपलोड कर सकते हैं।</li>
    </ol>

    <div class="callout callout-success">
        <strong>सुरक्षा:</strong> सभी अपलोड की गई साक्ष्य फ़ाइलें डेटाबेस में संग्रहीत होने से पहले एन्क्रिप्ट (AES-256-CBC) की जाती हैं। जब आप साक्ष्य डाउनलोड करते हैं, तो इसे तुरंत डिक्रिप्ट किया जाता है। यह सुनिश्चित करता है कि संवेदनशील अनुपालन दस्तावेज़ विश्राम में सुरक्षित हैं।
    </div>

    <h3>साक्ष्य लाइब्रेरी</h3>
    <p>आप <span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span> के माध्यम से भी साक्ष्य अलग से प्रबंधित कर सकते हैं। यह पृष्ठ प्रकार, स्थिति और समाप्ति तिथि के अनुसार फ़िल्टरिंग के साथ सभी मूल्यांकन और नियंत्रणों में सभी साक्ष्य दिखाता है।</p>
</div>


<div class="doc-section" id="grc-step4">
    <h2>चरण 4: अपने अनुपालन स्कोर देखें</h2>
    <p>जैसे ही आप प्रश्नों के उत्तर देते हैं, प्लेटफ़ॉर्म वास्तविक समय में प्रत्येक फ्रेमवर्क के लिए आपके अनुपालन प्रतिशत की गणना करता है।</p>

    <h3>Frameworks पृष्ठ पर स्कोर देखना</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span> पर जाएं।</li>
        <li>पृष्ठ के शीर्ष पर, आपको एक <span class="field-label">Assessment</span> ड्रॉपडाउन दिखाई देगा। उस मूल्यांकन का चयन करें जिसके लिए आप स्कोर देखना चाहते हैं। डिफ़ॉल्ट रूप से, सबसे हालिया मूल्यांकन चुना जाता है।</li>
        <li>ड्रॉपडाउन के नीचे, आपको फ्रेमवर्क कार्ड दिखाई देंगे &mdash; प्रत्येक अनुपालन फ्रेमवर्क के लिए एक जिसमें प्रश्न मैप किए गए हैं। प्रत्येक कार्ड दिखाता है:
            <ul>
                <li>एक <strong>donut chart</strong> जो समग्र अनुपालन प्रतिशत दिखाता है (जैसे, 75%)</li>
                <li><strong>फ्रेमवर्क कोड और नाम</strong> (जैसे, "SOC2 &mdash; SOC 2 Type II")</li>
                <li><strong>औसत परिपक्वता</strong> स्कोर (यदि परिपक्वता डेटा मौजूद है, जैसे "3.50 / 4.00" के रूप में प्रदर्शित)</li>
                <li>मीट्रिक गणना: <strong>Conforming</strong>, <strong>Partial</strong>, <strong>Non-Conforming</strong>, और <strong>Total Mapped</strong></li>
            </ul>
        </li>
        <li>उस फ्रेमवर्क के लिए विस्तृत <strong>Compliance Report</strong> खोलने के लिए किसी भी फ्रेमवर्क कार्ड पर क्लिक करें।</li>
    </ol>

    <h3>अनुपालन प्रतिशत गणना</h3>
    <p>अनुपालन प्रतिशत इस प्रकार गणना की जाती है:</p>
    <div class="example-box">
        <strong>सूत्र:</strong> <code>(Conforming + Partial &times; 0.5) &divide; Applicable Requirements &times; 100</code><br><br>
        &bull; <strong>Conforming</strong> आवश्यकताएं 100% पूर्ण के रूप में गिनी जाती हैं<br>
        &bull; <strong>Partial</strong> आवश्यकताएं 50% पूर्ण के रूप में गिनी जाती हैं<br>
        &bull; <strong>Not Applicable</strong> आवश्यकताएं गणना से बाहर की जाती हैं<br>
        &bull; <strong>Non-Conforming</strong> और <strong>Not Assessed</strong> आवश्यकताएं 0% के रूप में गिनी जाती हैं
    </div>

    <h3>वर्तमान में समर्थित फ्रेमवर्क</h3>
    <table class="doc-table">
        <tr><th>फ्रेमवर्क</th><th>संस्करण</th><th>मैप किए गए प्रश्न</th></tr>
        <tr><td>NIST Cybersecurity Framework (CSF)</td><td>2.0</td><td>146</td></tr>
        <tr><td>ISO/IEC 27001</td><td>2022</td><td>146</td></tr>
        <tr><td>SOC 2 Type II</td><td>2017</td><td>146</td></tr>
        <tr><td>PCI DSS</td><td>4.0</td><td>132</td></tr>
        <tr><td>CMMC / NIST 800-171</td><td>v2.0</td><td>97</td></tr>
        <tr><td>CIS Controls</td><td>v8</td><td>95</td></tr>
        <tr><td>NIST SP 800-171</td><td>Rev 2</td><td>90</td></tr>
        <tr><td>HIPAA Security Rule</td><td>2013</td><td>61</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-step5">
    <h2>चरण 5: फ्रेमवर्क अनुपालन रिपोर्ट बनाएं</h2>
    <p>एक बार जब आप प्रश्नों के उत्तर दे देते हैं, तो आप किसी भी फ्रेमवर्क के लिए एक विस्तृत अनुपालन रिपोर्ट बना सकते हैं। यह रिपोर्ट लेखापरीक्षकों, नियामकों या प्रबंधन के साथ साझा करने के लिए उपयुक्त है।</p>

    <h3>रिपोर्ट कैसे बनाएं</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span> पर जाएं।</li>
        <li>शीर्ष पर <span class="field-label">Assessment</span> ड्रॉपडाउन से अपना मूल्यांकन चुनें।</li>
        <li>उस फ्रेमवर्क कार्ड पर क्लिक करें जिस पर आप रिपोर्ट करना चाहते हैं (जैसे, "SOC2 &mdash; SOC 2 Type II")।</li>
        <li><strong>Framework Compliance Report</strong> पृष्ठ खुलता है, जो दिखाता है:
            <ul>
                <li><strong>रिपोर्ट हेडर</strong> &mdash; फ्रेमवर्क नाम, मूल्यांकन शीर्षक, प्रकार, स्थिति, दायरा, प्रमुख लेखापरीक्षक, तिथियां और समग्र अनुपालन प्रतिशत</li>
                <li><strong>सारांश आंकड़े</strong> &mdash; क्लिक करने योग्य कार्ड जो कुल आवश्यकताएं, Conforming, Partial, Non-Conforming, Not Assessed और N/A गणनाएं दिखाते हैं</li>
                <li><strong>आवश्यकता कार्ड</strong> &mdash; प्रति फ्रेमवर्क आवश्यकता एक कार्ड, जो आवश्यकता संदर्भ, शीर्षक, स्थिति बैज और उनकी प्रतिक्रियाओं के साथ सभी मैप किए गए प्रश्न दिखाता है</li>
            </ul>
        </li>
        <li>स्थिति के अनुसार <strong>आवश्यकताओं को फ़िल्टर करने</strong> के लिए, शीर्ष पर किसी भी सारांश आंकड़े कार्ड पर क्लिक करें। उदाहरण के लिए, केवल non-conforming आवश्यकताएं दिखाने के लिए <strong>Non-Conforming</strong> पर क्लिक करें। सभी दिखाने के लिए फिर से क्लिक करें (या "Total Requirements" पर क्लिक करें)।</li>
        <li><strong>रिपोर्ट प्रिंट करने के लिए</strong>, शीर्ष पर <span class="btn-label">Print Report</span> बटन पर क्लिक करें। आपके ब्राउज़र का प्रिंट डायलॉग खुलेगा। आप कागज पर प्रिंट कर सकते हैं या PDF फ़ाइल बनाने के लिए "Save as PDF" चुन सकते हैं।</li>
    </ol>

    <h3>प्रत्येक आवश्यकता कार्ड क्या दिखाता है</h3>
    <p>रिपोर्ट में प्रत्येक आवश्यकता के लिए, आपको दिखाई देगा:</p>
    <ul>
        <li><strong>आवश्यकता संदर्भ</strong> &mdash; आधिकारिक संदर्भ संख्या (जैसे, SOC 2 के लिए "CC6.1")</li>
        <li><strong>आवश्यकता शीर्षक</strong> &mdash; आवश्यकता क्या कहती है</li>
        <li><strong>स्थिति बैज</strong> &mdash; रंग-कोडित: हरा (Conforming), एम्बर (Partial), लाल (Non-Conforming), ग्रे (Not Assessed / N/A)</li>
        <li><strong>मैप किए गए प्रश्न</strong> &mdash; प्रत्येक प्रश्न जो इस आवश्यकता से मैप होता है, दिखाता है:
            <ul>
                <li>प्रश्न संदर्भ और पाठ</li>
                <li>परिपक्वता रेटिंग (1-4) एक दृश्य बार के साथ</li>
                <li>अनुरूपता स्थिति</li>
                <li>सत्यापन स्थिति (Pending, Validated, Rejected, Needs Review)</li>
                <li>मूल्यांकनकर्ता नाम और तिथि</li>
                <li>मैपिंग शक्ति (Exact, Strong, Partial, Related)</li>
                <li>मूल्यांकनकर्ता नोट</li>
                <li>सत्यापन नोट</li>
                <li>साक्ष्य अटैचमेंट (डाउनलोड लिंक के साथ)</li>
            </ul>
        </li>
    </ul>
</div>


<div class="doc-section" id="grc-fairscore">
    <h2>CSF Maturity Score डैशबोर्ड</h2>
    <p><strong>CSF Maturity Score</strong> पृष्ठ एक दृश्य डैशबोर्ड प्रदान करता है जो NIST Cybersecurity Framework के अनुरूप, सभी 14 सुरक्षा डोमेन में आपके संगठन की परिपक्वता दिखाता है।</p>

    <h3>कैसे पहुंचें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">CSF Maturity Score</span> पर जाएं।</li>
        <li>यदि आपके पास एकाधिक मूल्यांकन हैं, तो ड्रॉपडाउन से वांछित एक चुनें।</li>
        <li>पृष्ठ दिखाता है:
            <ul>
                <li><strong>Overall FAIR Score</strong> &mdash; सभी डोमेन में एक भारित औसत परिपक्वता स्कोर</li>
                <li><strong>Radar Chart</strong> &mdash; सभी 14 डोमेन में आपके स्कोर प्लॉट करने वाला एक दृश्य स्पाइडर/रडार चार्ट</li>
                <li><strong>Domain Score Cards</strong> &mdash; प्रत्येक डोमेन के लिए व्यक्तिगत कार्ड जो औसत परिपक्वता, उत्तर दिए गए प्रश्न और अनुरूपता विवरण दिखाते हैं</li>
                <li><strong>Framework Compliance Bars</strong> &mdash; प्रति फ्रेमवर्क अनुपालन प्रतिशत दिखाने वाली क्षैतिज पट्टियां</li>
                <li><strong>Gap Analysis Summary</strong> &mdash; वे डोमेन जहां स्कोर लक्ष्य से नीचे हैं</li>
            </ul>
        </li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grc-fairscore.png" alt="CSF Maturity Score dashboard with radar chart" loading="lazy">
        <figcaption><strong>GRC Module &rarr; CSF Maturity Score.</strong> चार हेडलाइन टाइलें &mdash; <em>CSF Maturity Score</em> (स्केल आपके कॉन्फ़िगर किए गए परिपक्वता मॉडल को दर्शाती है; डिफ़ॉल्ट 1&ndash;4), <em>Compliance Rate</em>, <em>Questions Answered</em>, और <em>Gaps Found</em> &mdash; एक नज़र में आपकी स्थिति का सारांश देती हैं। <strong>Security Domain Maturity Radar</strong> सभी 14 डोमेन प्लॉट करता है, और दाईं ओर की सूची प्रत्येक डोमेन का सटीक औसत स्कोर देती है। शीर्ष पर ड्रॉपडाउन से वह मूल्यांकन चुनें जो आप चाहते हैं।</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-gaps">
    <h2>Gap Analysis</h2>
    <p><strong>Gap Analysis</strong> पृष्ठ एक मूल्यांकन के दौरान पाई गई हर कमज़ोरी &mdash; हर प्रश्न जिसका उत्तर <strong>Non-Conforming</strong> या <strong>Partial</strong> था &mdash; को एक प्राथमिकतापूर्ण कार्यसूची में एकत्र करता है। यह प्रश्न का उत्तर देता है "हम कहाँ कम पड़ रहे हैं, और प्रत्येक कमी किसे प्रभावित करती है?"</p>

    <h3>कैसे पहुंचें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Gaps</span> पर जाएं।</li>
        <li><span class="field-label">Assessment</span> ड्रॉपडाउन से वह मूल्यांकन चुनें जिसका आप विश्लेषण करना चाहते हैं।</li>
    </ol>

    <h3>पृष्ठ क्या दिखाता है</h3>
    <p>शीर्ष पर चार सारांश टाइलें आपके <strong>Total Gaps</strong>, <strong>Non-Conforming</strong>, <strong>Partial</strong>, और <strong>With Linked Risk</strong> गैप गिनती हैं। उनके नीचे, प्रत्येक गैप एक पंक्ति के रूप में सूचीबद्ध है जिसमें:</p>
    <ul>
        <li><strong>गंभीरता</strong> &mdash; एक बैज: <em>Non-Conforming</em> (लाल) या <em>Partial</em> (एम्बर)।</li>
        <li><strong>डोमेन</strong> और <strong>Ref</strong> &mdash; सुरक्षा डोमेन और सटीक प्रश्न संदर्भ (जैसे, <code>GOV-08</code>)।</li>
        <li><strong>Finding</strong> &mdash; प्रश्न पाठ जो वर्णन करता है कि क्या गायब है।</li>
        <li><strong>Framework Impact</strong> &mdash; हर उस फ्रेमवर्क आवश्यकता के लिए बैज जिसे यह गैप प्रभावित करता है, ताकि आप एक नज़र में देख सकें कि एक एकल सुधार एक साथ SOC 2, ISO 27001, PCI DSS और अधिक में सुधार करता है।</li>
        <li><strong>Risk</strong> &mdash; क्या इस गैप के लिए कोई जोखिम लॉग किया गया है, और पूर्ण विवरण खोलने के लिए एक <span class="btn-label">View</span> क्रिया।</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/grc-gaps.png" alt="Gap Analysis page listing non-conforming and partial findings" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Gaps.</strong> प्रत्येक non-conforming या partial प्रतिक्रिया एक गैप बन जाती है। <strong>Framework Impact</strong> कॉलम दिखाता है कि प्रत्येक फ्रेमवर्क में कौन सी आवश्यकताएं गैप को छूती हैं &mdash; एक गैप बंद करने से कई फ्रेमवर्क एक साथ उठ सकते हैं।</figcaption>
    </figure>
</div>


<div class="doc-section" id="grc-frameworks">
    <h2>Frameworks पृष्ठ</h2>
    <p><strong>Frameworks</strong> पृष्ठ सभी समर्थित फ्रेमवर्क में अनुपालन स्थिति देखने के लिए आपका केंद्रीय हब है। यह मूल्यांकन-संचालित अनुपालन डेटा दिखाता है।</p>

    <h3>कैसे उपयोग करें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Frameworks</span> पर जाएं।</li>
        <li><span class="field-label">Assessment</span> ड्रॉपडाउन से एक मूल्यांकन चुनें। पृष्ठ आपके सबसे हालिया मूल्यांकन पर डिफ़ॉल्ट होता है।</li>
        <li>पृष्ठ एक ग्रिड में फ्रेमवर्क कार्ड प्रदर्शित करता है। केवल मैप किए गए प्रश्नों वाले फ्रेमवर्क दिखाई देते हैं। प्रत्येक कार्ड अनुपालन प्रतिशत, परिपक्वता स्कोर और मीट्रिक गणनाएं दिखाता है।</li>
        <li>विस्तृत अनुपालन रिपोर्ट खोलने के लिए एक फ्रेमवर्क कार्ड पर क्लिक करें।</li>
    </ol>

    <figure class="doc-figure">
        <img src="app/docs/grc-frameworks.png" alt="Compliance Frameworks page with per-framework compliance cards" loading="lazy">
        <figcaption><strong>GRC Module &rarr; Frameworks.</strong> शीर्ष टाइलें आपके फ्रेमवर्क, औसत तत्परता, कुल आवश्यकताएं और कितनी <em>ध्यान की जरूरत</em> है, गिनती हैं। प्रत्येक कार्ड एक फ्रेमवर्क का अनुपालन donut, उसकी औसत परिपक्वता और Conforming / Partial / Non-Conforming / Total-Mapped विवरण दिखाता है। उस फ्रेमवर्क की पूर्ण अनुपालन रिपोर्ट खोलने के लिए किसी भी कार्ड पर क्लिक करें।</figcaption>
    </figure>

    <h3>Framework Requirement Tree</h3>
    <p>यदि आप इस पृष्ठ पर मूल्यांकन <em>चुने बिना</em> जाते हैं (या कहीं और से एक फ्रेमवर्क लिंक पर क्लिक करके), तो आपको <strong>Requirement Tree</strong> दृश्य दिखाई देगा। यह एक फ्रेमवर्क के भीतर सभी आवश्यकताओं की पदानुक्रमिक संरचना, साथ ही मैप किए गए नियंत्रण और कार्यान्वयन स्थिति दिखाता है। प्रशासक और Cyber GRC उपयोगकर्ता यहां कस्टम आवश्यकताएं जोड़, संपादित और हटा सकते हैं।</p>
</div>


<div class="doc-section" id="grc-controls">
    <h2>आंतरिक नियंत्रण</h2>
    <p><strong>Internal Controls</strong> वे विशिष्ट सुरक्षा उपाय हैं जो आपके संगठन ने लागू किए हैं। उदाहरण: "सभी सिस्टम पर Multi-Factor Authentication," "दैनिक एन्क्रिप्टेड बैकअप," "वार्षिक पेनेट्रेशन परीक्षण।"</p>

    <h3>नियंत्रण कैसे बनाएं</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Internal Controls</span> पर जाएं।</li>
        <li><span class="btn-label">+ New Control</span> पर क्लिक करें।</li>
        <li>फ़ील्ड भरें:
            <ul>
                <li><span class="field-label">Control Title</span> &mdash; एक छोटा नाम (जैसे, "MFA for all user accounts")</li>
                <li><span class="field-label">Description</span> &mdash; यह नियंत्रण क्या करता है इसका विस्तृत विवरण</li>
                <li><span class="field-label">Control Type</span> &mdash; Preventive, Detective, Corrective, या Directive</li>
                <li><span class="field-label">Category</span> &mdash; Technical, Administrative, या Physical</li>
                <li><span class="field-label">Implementation Status</span> &mdash; Planned, In Progress, Implemented, या Not Applicable</li>
                <li><span class="field-label">Effectiveness</span> &mdash; Not Tested, Ineffective, Partially Effective, या Effective</li>
                <li><span class="field-label">Risk Level</span> &mdash; Low, Medium, High, या Critical</li>
                <li><span class="field-label">Owner</span> &mdash; जिम्मेदार व्यक्ति (Administrator और Cyber GRC समूह के सदस्यों तक सीमित)</li>
                <li><span class="field-label">Test Frequency</span> &mdash; यह नियंत्रण कितनी बार परीक्षण किया जाता है (Daily, Weekly, Monthly, आदि)</li>
            </ul>
        </li>
        <li><strong>Framework Mapping</strong> के अंतर्गत, चुनें कि यह नियंत्रण कौन सी फ्रेमवर्क आवश्यकताएं पूरी करता है। आप एक नियंत्रण को एकाधिक फ्रेमवर्क की आवश्यकताओं से मैप कर सकते हैं।</li>
        <li><span class="btn-label">Save</span> पर क्लिक करें।</li>
    </ol>

    <div class="callout callout-success">
        <strong>मुख्य लाभ &mdash; क्रॉस-फ्रेमवर्क मैपिंग:</strong> "MFA" जैसा एक एकल नियंत्रण एक साथ SOC 2 (CC6.1), ISO 27001 (A.8.5), PCI DSS (8.4.2), और NIST CSF (PR.AC-7) में आवश्यकताओं को पूरा कर सकता है। इसे एक बार मैप करें और यह सभी फ्रेमवर्क को कवर करता है।
    </div>
</div>


<div class="doc-section" id="grc-crosswalk">
    <h2>Framework Crosswalk</h2>
    <p><strong>Framework Crosswalk</strong> दिखाता है कि एक फ्रेमवर्क का अनुपालन स्वचालित रूप से दूसरे के लिए कवरेज कैसे प्रदान करता है। उदाहरण के लिए, यदि आप SOC 2 अनुरूप हैं, तो आप ISO 27001 का कितना हिस्सा पहले से कवर कर चुके हैं?</p>

    <h3>कैसे उपयोग करें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">Framework Crosswalk</span> पर जाएं।</li>
        <li>एक <span class="field-label">Source Framework</span> चुनें (वह फ्रेमवर्क जो आपने पहले से पूरी की है, जैसे, "SOC 2")।</li>
        <li>एक <span class="field-label">Target Framework</span> चुनें (वह फ्रेमवर्क जिसके विरुद्ध आप तुलना करना चाहते हैं, जैसे, "ISO 27001")।</li>
        <li>crosswalk तालिका दिखाती है कि आपके स्रोत नियंत्रणों द्वारा कौन सी लक्ष्य आवश्यकताएं कवर की गई हैं, और किसमें गैप हैं।</li>
    </ol>
</div>


<div class="doc-section" id="grc-evidence">
    <h2>Evidence Library</h2>
    <p><strong>Evidence Library</strong> आपके संगठन में सभी अनुपालन साक्ष्य के लिए एक केंद्रीकृत भंडार है।</p>

    <h3>साक्ष्य कैसे अपलोड करें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Evidence Library</span> पर जाएं।</li>
        <li><span class="btn-label">+ Upload Evidence</span> पर क्लिक करें।</li>
        <li>भरें: <span class="field-label">Title</span>, <span class="field-label">Evidence Type</span> (screenshot, document, certificate, configuration, report, आदि), <span class="field-label">Description</span>, और वैकल्पिक रूप से एक <span class="field-label">Expiry Date</span>।</li>
        <li>अपलोड करने के लिए फ़ाइल चुनें।</li>
        <li><span class="btn-label">Upload</span> पर क्लिक करें। फ़ाइल एन्क्रिप्ट और सुरक्षित रूप से संग्रहीत की जाती है।</li>
        <li>आप फिर इस साक्ष्य को विशिष्ट नियंत्रणों या मूल्यांकन प्रतिक्रियाओं से लिंक कर सकते हैं।</li>
    </ol>

    <h3>साक्ष्य स्थितियाँ</h3>
    <table class="doc-table">
        <tr><th>स्थिति</th><th>अर्थ</th></tr>
        <tr><td><strong>Current</strong></td><td>सक्रिय, वैध साक्ष्य</td></tr>
        <tr><td><strong>Expired</strong></td><td>समाप्ति तिथि बीत गई &mdash; ताज़ा करने की आवश्यकता है</td></tr>
        <tr><td><strong>Superseded</strong></td><td>नए साक्ष्य द्वारा प्रतिस्थापित</td></tr>
        <tr><td><strong>Draft</strong></td><td>अपलोड किया गया लेकिन अभी तक समीक्षा या अंतिम रूप नहीं दिया गया</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-policies">
    <h2>Policy Management</h2>
    <p><strong>Policies</strong> पृष्ठ एक पूर्ण नीति जीवनचक्र प्रदान करता है &mdash; मसौदे से अनुमोदन, प्रकाशन और आवधिक समीक्षा तक।</p>

    <h3>नीति कैसे बनाएं</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Policy Management</span> &rarr; <span class="menu-label">Policies</span> पर जाएं।</li>
        <li><span class="btn-label">+ New Policy</span> पर क्लिक करें।</li>
        <li>भरें: <span class="field-label">Title</span>, <span class="field-label">Category</span> (Security, Privacy, Compliance, Operational, HR, IT, आदि), <span class="field-label">Review Frequency</span> (नीति की कितनी बार समीक्षा होनी चाहिए)।</li>
        <li>रिच टेक्स्ट एडिटर का उपयोग करके नीति सामग्री लिखें।</li>
        <li><span class="btn-label">Save</span> पर क्लिक करें। नीति <span class="status-label">Draft</span> स्थिति में बनाई गई है।</li>
        <li>जब तैयार हो, <strong>Review</strong> &rarr; <strong>Approve</strong> &rarr; <strong>Publish</strong> के लिए सबमिट करें।</li>
    </ol>

    <h3>नीति जीवनचक्र</h3>
    <p><span class="status-label">Draft</span> &rarr; <span class="status-label">Review</span> &rarr; <span class="status-label">Approved</span> &rarr; <span class="status-label">Published</span> &rarr; (आवधिक समीक्षा या <span class="status-label">Retired</span>)</p>
</div>


<div class="doc-section" id="grc-audits">
    <h2>Audits &amp; Findings</h2>
    <p><strong>Audits</strong> पृष्ठ पूर्ण ऑडिट जीवनचक्र का प्रबंधन करता है &mdash; योजना से फ़ील्डवर्क, निष्कर्ष, उपचार और बंद करने तक।</p>

    <h3>ऑडिट कैसे बनाएं</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Audits</span> पर जाएं।</li>
        <li><span class="btn-label">+ New Audit</span> पर क्लिक करें।</li>
        <li>भरें: <span class="field-label">Title</span>, <span class="field-label">Audit Type</span> (Internal, External, Certification, Surveillance, Readiness), <span class="field-label">Framework</span>, <span class="field-label">Lead Auditor</span>, <span class="field-label">Planned Start/End Dates</span>।</li>
        <li><span class="btn-label">Create</span> पर क्लिक करें।</li>
    </ol>

    <h3>निष्कर्ष रिकॉर्ड करना</h3>
    <ol class="steps">
        <li>एक ऑडिट खोलें और <span class="btn-label">+ Add Finding</span> पर क्लिक करें।</li>
        <li>भरें: <span class="field-label">Title</span>, <span class="field-label">Severity</span> (Informational, Low, Medium, High, Critical), <span class="field-label">Finding Type</span> (Nonconformity, Observation, Opportunity, Strength), और <span class="field-label">Description</span>।</li>
        <li>निष्कर्ष को विशिष्ट फ्रेमवर्क आवश्यकताओं या नियंत्रणों से मैप करें।</li>
        <li>एक नियत तिथि के साथ टीम के सदस्य को उपचार असाइन करें।</li>
        <li><strong>Verified Closed</strong> स्थिति तक उपचार प्रगति ट्रैक करें।</li>
    </ol>

    <h3>ऑडिट स्थितियाँ</h3>
    <table class="doc-table">
        <tr><th>स्थिति</th><th>अर्थ</th></tr>
        <tr><td><strong>Planning</strong></td><td>दायरा, उद्देश्य और शेड्यूल परिभाषित करना</td></tr>
        <tr><td><strong>Fieldwork</strong></td><td>सक्रिय परीक्षण, साक्ष्य समीक्षा और साक्षात्कार</td></tr>
        <tr><td><strong>Reporting</strong></td><td>ऑडिट रिपोर्ट का मसौदा तैयार करना और निष्कर्ष दस्तावेज़ीकृत करना</td></tr>
        <tr><td><strong>Remediation</strong></td><td>निष्कर्ष रिपोर्ट किए गए हैं; टीम मुद्दों को ठीक कर रही है</td></tr>
        <tr><td><strong>Closed</strong></td><td>सभी निष्कर्ष हल हुए और ऑडिट पूर्ण</td></tr>
    </table>
</div>


<div class="doc-section" id="grc-risks">
    <h2>Risk Register</h2>
    <p><strong>Risk Register</strong> संभावना/प्रभाव स्कोरिंग, उपचार योजनाओं और नियंत्रणों के लिंक के साथ संगठनात्मक जोखिम ट्रैक करता है।</p>

    <h3>जोखिम कैसे जोड़ें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Risk Register</span> पर जाएं।</li>
        <li><span class="btn-label">+ New Risk</span> पर क्लिक करें।</li>
        <li>भरें: <span class="field-label">Title</span>, <span class="field-label">Description</span>, <span class="field-label">Category</span> (Strategic, Operational, Financial, Compliance, Reputational, Technology, Third Party)।</li>
        <li><span class="field-label">Likelihood</span> (Rare, Unlikely, Possible, Likely, Almost Certain) और <span class="field-label">Impact</span> (Insignificant, Minor, Moderate, Major, Catastrophic) सेट करें।</li>
        <li>सिस्टम <strong>Inherent Risk Score</strong> (Likelihood &times; Impact, 1-25 पैमाने पर) की गणना करता है।</li>
        <li>एक <span class="field-label">Treatment Strategy</span> चुनें: Accept, Mitigate, Transfer, या Avoid।</li>
        <li>यह दिखाने के लिए प्रासंगिक आंतरिक नियंत्रण लिंक करें कि जोखिम को कैसे कम किया जा रहा है। सिस्टम नियंत्रणों के बाद <strong>Residual Risk Score</strong> की गणना करता है।</li>
    </ol>
</div>


<div class="doc-section" id="grc-monitors">
    <h2>Continuous Monitors</h2>
    <p><strong>Continuous Monitors</strong> स्वचालित जांच हैं जो एक शेड्यूल पर (प्रति घंटे, दैनिक, साप्ताहिक या मासिक) आपके सुरक्षा नियंत्रण सत्यापित करती हैं।</p>

    <h3>Monitor कैसे बनाएं</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Evidence &amp; Monitoring</span> &rarr; <span class="menu-label">Continuous Monitors</span> पर जाएं।</li>
        <li><span class="btn-label">+ New Monitor</span> पर क्लिक करें।</li>
        <li>भरें: <span class="field-label">Title</span>, <span class="field-label">Check Type</span>, <span class="field-label">Frequency</span> (Hourly, Daily, Weekly, Monthly), और <span class="field-label">Collector Configuration</span> (जांच के लिए JSON सेटिंग)।</li>
        <li>Monitor को एक आंतरिक नियंत्रण से लिंक करें।</li>
        <li>Monitor सक्षम करें। यह कॉन्फ़िगर किए गए शेड्यूल पर स्वचालित रूप से चलेगा।</li>
        <li>Monitor विवरण पृष्ठ पर परिणाम (Pass, Fail, Error, Warning) और निष्पादन इतिहास देखें।</li>
    </ol>
</div>


<div class="doc-section" id="grc-tasks">
    <h2>Task Inbox</h2>
    <p><strong>Task Inbox</strong> सभी मूल्यांकन में आपको असाइन किए गए सभी GRC कार्य दिखाता है। मूल्यांकन के दौरान साक्ष्य संग्रह, उपचार, समीक्षा या दस्तावेज़ीकरण जैसे काम सौंपने के लिए कार्य बनाए जाते हैं।</p>

    <h3>कैसे उपयोग करें</h3>
    <ol class="steps">
        <li><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Assessment &amp; Audit</span> &rarr; <span class="menu-label">Task Inbox</span> पर जाएं।</li>
        <li>आपको आपको असाइन किए गए कार्यों की एक सूची दिखाई देगी। प्रत्येक कार्य दिखाता है: शीर्षक, प्रकार (Evidence Request, Remediation, Review, Documentation, Implementation), प्राथमिकता, नियत तिथि और स्थिति।</li>
        <li>विवरण देखने और उसकी स्थिति अपडेट करने के लिए एक कार्य पर क्लिक करें।</li>
        <li>शुरू करने पर कार्यों को <span class="status-label">In Progress</span> और पूरा होने पर <span class="status-label">Completed</span> के रूप में चिह्नित करें।</li>
    </ol>
</div>


<div class="doc-section" id="grc-dashboard">
    <h2>GRC Dashboard</h2>
    <p><strong>GRC Dashboard</strong> आपका अनुपालन कमांड सेंटर है &mdash; आपकी पूरी GRC स्थिति का एक एकल-पृष्ठ अवलोकन।</p>

    <h3>डैशबोर्ड क्या दिखाता है</h3>
    <ul>
        <li><strong>Framework Compliance Heatmap</strong> &mdash; प्रत्येक फ्रेमवर्क के लिए रंग-कोडित अनुपालन प्रतिशत</li>
        <li><strong>Control Implementation Progress</strong> &mdash; कितने नियंत्रण लागू बनाम नियोजित हैं</li>
        <li><strong>Evidence Freshness</strong> &mdash; कितने साक्ष्य आइटम वर्तमान, समाप्त होने वाले या समाप्त हैं</li>
        <li><strong>Open Findings</strong> &mdash; अनसुलझे ऑडिट निष्कर्षों की गणना और गंभीरता विवरण</li>
        <li><strong>Policy Review Status</strong> &mdash; समीक्षा के लिए देय नीतियाँ</li>
        <li><strong>Monitor Health</strong> &mdash; continuous monitors की Pass/fail स्थिति</li>
        <li><strong>Risk Register Summary</strong> &mdash; गंभीरता के अनुसार खुले जोखिम</li>
    </ul>

    <h3>कैसे पहुंचें</h3>
    <p><span class="menu-label">GRC Module</span> &rarr; <span class="menu-label">Compliance</span> &rarr; <span class="menu-label">GRC Dashboard</span> पर जाएं।</p>
</div>


<!-- ================================================================
     TPRM MODULE
     ================================================================ -->
<div class="doc-section" id="tprm-overview">
    <h2>TPRM मॉड्यूल: Third Party Risk Management क्या है?</h2>
    <p>हर कंपनी बाहरी विक्रेताओं पर निर्भर करती है &mdash; क्लाउड प्रदाता, पेरोल कंपनियाँ, मार्केटिंग प्लेटफ़ॉर्म, IT सलाहकार। प्रत्येक विक्रेता के पास आपके डेटा या सिस्टम तक पहुंच हो सकती है। <strong>TPRM</strong> आपको उत्तर देने में मदद करता है: "प्रत्येक विक्रेता कितना जोखिम भरा है, और क्या वे हमारे डेटा की सुरक्षा कर रहे हैं?"</p>
    <ul>
        <li>एक स्थान पर अपने सभी विक्रेता जोड़ें और ट्रैक करें</li>
        <li>एक जोखिम टियर असाइन करें (Tier 1 = उच्चतम जोखिम, Tier 3 = सबसे कम)</li>
        <li>विक्रेताओं को सुरक्षा प्रश्नावलियाँ (मूल्यांकन) भेजें</li>
        <li>बाहरी सुरक्षा रेटिंग सेवाओं का उपयोग करके विक्रेताओं को स्वचालित रूप से स्कोर करें</li>
        <li>संभावित वित्तीय नुकसान का अनुमान लगाने के लिए मात्रात्मक जोखिम विश्लेषण (FAIR) करें</li>
        <li>4th-पार्टी जोखिम ट्रैक करें (आपके विक्रेताओं के विक्रेता)</li>
        <li>अप्रबंधित SaaS एप्लिकेशन खोजें (Shadow SaaS)</li>
    </ul>
</div>

<div class="doc-section" id="tprm-add-vendor">
    <h2>नया विक्रेता जोड़ना</h2>
    <ol class="steps">
        <li>बाएं साइडबार में, <span class="menu-label">TPRM Module</span> विस्तारित करें, फिर <span class="menu-label">Stakeholders</span> अनुभाग विस्तारित करें।</li>
        <li><span class="menu-label">New Request</span> पर क्लिक करें। यह विक्रेता ऑनबोर्डिंग फ़ॉर्म खोलता है।</li>
        <li>आवश्यक फ़ील्ड भरें:
            <ul>
                <li><span class="field-label">Vendor Name</span> &mdash; कंपनी का कानूनी नाम (जैसे, "Acme Cloud Services")</li>
                <li><span class="field-label">Vendor Domain</span> &mdash; https:// के बिना उनकी वेबसाइट डोमेन (जैसे, "acmecloud.com")। सुरक्षा स्कोरिंग इंजन द्वारा विक्रेता को स्कैन करने के लिए उपयोग किया जाता है।</li>
            </ul>
        </li>
        <li>अनुशंसित वैकल्पिक फ़ील्ड भरें:
            <ul>
                <li><span class="field-label">Vendor Type</span> &mdash; Technology, Professional Services, Financial Services, HR/Benefits, आदि</li>
                <li><span class="field-label">Vendor Tier</span> &mdash; 1 (Critical), 2 (Important), या 3 (Standard)</li>
                <li><span class="field-label">Primary Contact Name</span>, <span class="field-label">Email</span>, <span class="field-label">Phone</span></li>
                <li><span class="field-label">PII Record Count</span> &mdash; यह विक्रेता कितने व्यक्तिगत रिकॉर्ड तक पहुंचता है</li>
                <li><span class="field-label">SPII Record Count</span> &mdash; कितने संवेदनशील व्यक्तिगत रिकॉर्ड (SSN, स्वास्थ्य डेटा)</li>
            </ul>
        </li>
        <li><span class="btn-label">Save</span> पर क्लिक करें। विक्रेता <strong>Draft</strong> स्थिति में बनाया गया है।</li>
    </ol>

    <div class="callout callout-info">
        <strong>विक्रेता टियर समझाए गए:</strong><br>
        &bull; <strong>Tier 1 (Critical)</strong> &mdash; संवेदनशील डेटा या महत्वपूर्ण सिस्टम तक पहुंच वाले विक्रेता। पूर्ण मूल्यांकन आवश्यक।<br>
        &bull; <strong>Tier 2 (Important)</strong> &mdash; मध्यम पहुंच वाले विक्रेता। मानक मूल्यांकन आवश्यक।<br>
        &bull; <strong>Tier 3 (Standard)</strong> &mdash; कम-जोखिम विक्रेता। केवल एक बुनियादी समीक्षा की आवश्यकता हो सकती है।
    </div>
</div>

<div class="doc-section" id="tprm-lifecycle">
    <h2>विक्रेता जीवनचक्र</h2>
    <p>विक्रेता एक परिभाषित जीवनचक्र से गुजरते हैं:</p>
    <p><span class="status-label">Draft</span> &rarr; <span class="status-label">Pending Review</span> &rarr; <span class="status-label">In Review</span> &rarr; <span class="status-label">Approved</span> (या <span class="status-label">Rejected</span>) &rarr; <span class="status-label">Active</span> &rarr; <span class="status-label">Annual Review</span> &rarr; <span class="status-label">Offboarded</span></p>
    <p>प्रत्येक चरण उचित वर्कफ़्लो, अधिसूचनाएं और आवश्यक क्रियाएं ट्रिगर करता है।</p>
</div>

<div class="doc-section" id="assessment-respondent">
    <h2>मूल्यांकन प्रत्युत्तरदाता <span class="new-badge">New in 2.6.2</span></h2>
    <p>प्रत्येक विक्रेता का एक निर्दिष्ट <strong>Questionnaire Respondent</strong> हो सकता है -- एक विशिष्ट संपर्क जो मुख्य विक्रेता संपर्क के बजाय (या उसके अतिरिक्त) सुरक्षा मूल्यांकन प्राप्त करता है।</p>
    <h3>प्रत्युत्तरदाता सेट करना</h3>
    <p>किसी विक्रेता का <span class="menu-label">Custom Data</span> टैब खोलें और <span class="field-label">Questionnaire Respondent</span> अनुभाग तक स्क्रॉल करें। एक नाम और ईमेल पता दर्ज करें, फिर <span class="field-label">Use as the default recipient for this vendor's assessments</span> टिक करें और सहेजें।</p>
    <p>जब चेकबॉक्स टिक किया जाता है, तो इस विक्रेता को भेजे जाने वाले सभी भविष्य के मूल्यांकन प्रत्युत्तरदाता ईमेल पर जाते हैं। प्रत्युत्तरदाता किसी भी समय बदला जा सकता है; मौजूदा प्रगति में मूल्यांकन प्रभावित नहीं होते।</p>
    <div class="callout callout-info">
        <strong>सुझाव:</strong> इसका उपयोग तब करें जब सुरक्षा प्रश्नावली एक विशिष्ट तकनीकी संपर्क (जैसे CISO या IT प्रबंधक) को जानी चाहिए, न कि फ़ाइल पर मुख्य विक्रेता ईमेल पते पर।
    </div>
</div>

<div class="doc-section" id="assessment-stakeholder-copy">
    <h2>हितधारक को मूल्यांकन भेजें <span class="new-badge">New in 2.6.2</span></h2>
    <p>मूल्यांकन बनाते या भेजते समय, Create Assessment फ़ॉर्म और Send Assessment बटन पर <span class="field-label">Also send to stakeholder</span> विकल्प दिखाई देता है। टिक करने पर, मूल्यांकन अधिसूचना ईमेल विक्रेता के असाइन किए गए हितधारक और किसी भी वैकल्पिक हितधारक को भी भेजी जाती है।</p>
    <p>यह तब उपयोगी है जब मूल्यांकन किसी विक्रेता प्रत्युत्तरदाता को जाता है लेकिन आप चाहते हैं कि आपकी आंतरिक टीम को दृश्यता हो कि यह भेजा गया था -- बिना उन्हें प्लेटफ़ॉर्म को मैन्युअल रूप से जांचने की आवश्यकता के।</p>
</div>

<div class="doc-section" id="tprm-assessments">
    <h2>विक्रेता मूल्यांकन</h2>
    <p>विक्रेता मूल्यांकन सुरक्षा प्रश्नावलियाँ हैं जो विक्रेताओं को उनकी सुरक्षा स्थिति का मूल्यांकन करने के लिए भेजी जाती हैं। उन्हें प्रबंधित करने के लिए <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Assessments</span> पर जाएं।</p>
    <ol class="steps">
        <li>एक विक्रेता का विवरण पृष्ठ खोलें।</li>
        <li><span class="btn-label">Send Assessment</span> पर क्लिक करें।</li>
        <li>विक्रेता के टियर के लिए उपयुक्त मूल्यांकन टेम्पलेट चुनें।</li>
        <li>विक्रेता को प्रश्नावली पूरी करने के लिए एक लिंक के साथ ईमेल मिलती है।</li>
        <li>सबमिट होने के बाद, विक्रेता की प्रतिक्रियाओं की समीक्षा करें और उन्हें स्कोर करें।</li>
    </ol>
</div>

<div class="doc-section" id="assessment-forms">
    <h2>मूल्यांकन फ़ॉर्म: डाउनलोड, भरें, आयात करें &amp; AI ऑटो-फ़िल <span class="new-badge">2.6.2 में नया</span></h2>
    <p>हर विक्रेता ब्राउज़र में प्रश्नावली का उत्तर देना नहीं चाहता। किसी व्यक्तिगत मूल्यांकन के पृष्ठ से (<span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Assessments</span> &rarr; एक मूल्यांकन खोलें) आप विक्रेता को एक ऑफ़लाइन प्रति दे सकते हैं, एक पूर्ण की गई फ़ाइल वापस ले सकते हैं, या किसी AI प्रदाता को विक्रेता के अपने प्रमाणपत्रों से उत्तर पूर्व-भरने दे सकते हैं। बटन मूल्यांकन के शीर्ष के पास एक पंक्ति में होते हैं।</p>

    <h3>मूल्यांकन को एक भरने योग्य फ़ाइल के रूप में डाउनलोड करें</h3>
    <ul>
        <li><span class="btn-label">Download PDF</span> &mdash; एक भरने योग्य PDF फ़ॉर्म। प्रत्येक प्रश्न एक वास्तविक फ़ॉर्म फ़ील्ड बन जाता है, इसलिए विक्रेता सीधे फ़ाइल में टाइप कर सकता है और बॉक्स टिक कर सकता है।</li>
        <li><span class="btn-label">Download Excel</span> &mdash; एक वास्तविक <code>.xlsx</code> वर्कबुक जिसे Excel, Google Sheets, या LibreOffice में पूरा किया जा सकता है। एकल-विकल्प प्रश्नों को इन-सेल ड्रॉपडाउन मिलते हैं, और सशर्त प्रश्न स्वचालित रूप से धूसर हो जाते हैं जब वे लागू नहीं होते।</li>
    </ul>
    <div class="callout callout-info">
        <strong>भरने योग्य PDF अब केवल Adobe में नहीं, बल्कि किसी भी ब्राउज़र में काम करता है।</strong> चेक बॉक्स में बेक किए गए appearances होते हैं ताकि वे Chrome, Edge और अन्य अंतर्निहित PDF व्यूअर में दिखें और टॉगल हों (पहले वे केवल Adobe Acrobat/Reader में काम करते थे)। एक टाइप-किया-नाम फ़ील्ड जिसका लेबल <strong>&ldquo;SIGNATURE (TYPE FULL NAME)&rdquo;</strong> है, किसी को भी किसी भी व्यूअर में हस्ताक्षर करने देता है; केवल-Adobe डिजिटल-हस्ताक्षर और दिनांक-हस्ताक्षरित फ़ील्ड Acrobat/Reader को छोड़कर छुपे रहते हैं, जो वास्तव में उनका उपयोग कर सकता है।
    </div>

    <h3>एक पूर्ण किया गया मूल्यांकन आयात करें (PDF, Excel, या CSV)</h3>
    <p>जब विक्रेता पूर्ण की गई फ़ाइल वापस भेजता है, तो <span class="btn-label">Import Completed Assessment</span> पर क्लिक करें और इसे अपलोड करें। प्लेटफ़ॉर्म प्रारूप का स्वचालित रूप से पता लगाता है &mdash; एक पूर्ण किया गया <strong>PDF</strong>, <strong>Excel (.xlsx)</strong>, या <strong>CSV</strong> &mdash; और उत्तरों को मूल्यांकन की मौजूदा प्रतिक्रियाओं में मर्ज करता है।</p>
    <div class="callout callout-warning">
        <strong>फ़ाइल का Reference मेल खाना चाहिए।</strong> प्रत्येक डाउनलोड की गई फ़ाइल में एक छुपा हुआ <strong>Reference</strong> (मूल्यांकन की ID) होता है। यदि Reference गायब है या किसी भिन्न मूल्यांकन से संबंधित है, तो आयात अस्वीकृत कर दिया जाता है और कुछ भी नहीं लिखा जाता &mdash; इसलिए उत्तर कभी भी गलत मूल्यांकन पर नहीं आ सकते।
    </div>

    <h3>इसके बजाय एक प्रमाणपत्र है? <span class="new-badge">2.6.2 में नया</span></h3>
    <p>मूल्यांकन पूरा करने वाले विक्रेता को एक शॉर्टकट की पेशकश की जा सकती है: यदि उनके पास एक प्रासंगिक प्रमाणन है, तो वे हर प्रश्न का उत्तर देने के बजाय इसे अपलोड कर सकते हैं। <strong>&ldquo;Do you have a Certificate?&rdquo;</strong> संकेत अब वह <strong>Certificate Upload Instructions</strong> दिखाता है जो टेम्पलेट लेखक ने लिखे थे, इसलिए यह अब केवल ISO 27001 तक सीमित नहीं है &mdash; एक टेम्पलेट एक SOC 2 Type 2, ISO 27001, या किसी अन्य प्रमाणपत्र को आमंत्रित कर सकता है। (टेम्पलेट लेखक यह पाठ Template Builder में सेट करते हैं; देखें <a href="#admin-templates">Assessment Template Builder</a>।)</p>

    <h3>प्रमाणनों से AI ऑटो-फ़िल <span class="new-badge">2.6.2 में नया</span></h3>
    <p>यदि आपके प्रशासक ने एक <a href="#admin-ai">AI प्रदाता</a> कॉन्फ़िगर किया है, तो एक अधिकृत समीक्षक AI को विक्रेता के अपलोड किए गए प्रमाणन दस्तावेज़ पढ़ने और प्रश्नावली पूर्व-भरने दे सकता है। मूल्यांकन पृष्ठ पर <span class="btn-label">&#9889; Auto-Fill from Certifications</span> पर क्लिक करें।</p>
    <figure class="doc-figure">
        <img src="app/docs/assessment-ai-autofill.png" alt="The Auto-Fill from Certifications button on a vendor assessment" loading="lazy">
        <figcaption><strong>Auto-Fill from Certifications.</strong> एक AI प्रदाता कॉन्फ़िगर होने पर, बटन <strong>Download PDF</strong>, <strong>Download Excel</strong>, और <strong>Import Completed Assessment</strong> के साथ दिखाई देता है। यह विक्रेता के वर्तमान प्रमाणन दस्तावेज़ पढ़ता है और उन प्रश्नों को भरता है जिनका वे दस्तावेज़ उत्तर देते हैं।</figcaption>
    </figure>
    <p>जब आप इसे क्लिक करते हैं तो आपको याद दिलाया जाता है: <em>&ldquo;This will analyze the vendor's certification documents and pre-fill unanswered questions. Existing answers will not be changed.&rdquo;</em> फिर AI विक्रेता के प्रमाणपत्रों के माध्यम से काम करता है और रिपोर्ट करता है, उदाहरण के लिए, <em>&ldquo;Filled 12 of 30 unanswered questions.&rdquo;</em> जानने योग्य कुछ बातें:</p>
    <ul>
        <li><strong>केवल वर्तमान प्रमाणपत्रों का उपयोग किया जाता है।</strong> यह विक्रेता के अपलोड किए गए दस्तावेज़ पढ़ता है जिनका प्रकार <em>Certification</em> है और जो <strong>सक्रिय और समाप्त नहीं हुए</strong> हैं (PDF, CSV, और Excel दस्तावेज़; सबसे हाल के कुछ)। एक समाप्त या प्रतिस्थापित प्रमाणपत्र को अनदेखा किया जाता है।</li>
        <li><strong>यह केवल रिक्त स्थान भरता है।</strong> जिन प्रश्नों का आप पहले ही उत्तर दे चुके हैं वे अछूते छोड़ दिए जाते हैं, और यह कभी भी किसी मौजूदा उत्तर को अधिलेखित नहीं करता।</li>
        <li><strong>यह केवल उसी से उत्तर देता है जो दस्तावेज़ वास्तव में कहते हैं।</strong> AI को अनुमान न लगाने का निर्देश दिया जाता है; जो कुछ भी वह दस्तावेज़ों से आत्मविश्वास से समर्थित नहीं कर सकता उसे किसी व्यक्ति द्वारा पूरा करने के लिए अनुत्तरित छोड़ दिया जाता है।</li>
        <li><strong>आप नियंत्रण में रहते हैं।</strong> भरे गए उत्तर सहेजे जाते हैं और पृष्ठ उन्हें दिखाते हुए रीलोड होता है, ताकि मूल्यांकन सबमिट होने से पहले आप किसी भी उत्तर की समीक्षा और परिवर्तन कर सकें।</li>
    </ul>
    <div class="callout callout-info">
        <strong>इसका उपयोग कौन कर सकता है, और यह कब दिखाई देता है।</strong> बटन केवल <strong>Administrators</strong> और <strong>Cyber TPRM</strong> उपयोगकर्ताओं को दिखाया जाता है, केवल तभी जब एक AI प्रदाता सक्षम हो, और केवल तभी जब विक्रेता के पास फ़ाइल पर कम से कम एक वर्तमान प्रमाणन दस्तावेज़ हो। यह पूर्ण किए गए मूल्यांकन पर छुपा होता है।
    </div>
</div>

<div class="doc-section" id="tprm-action-plan">
    <h2>Vendor Action Plan <span class="new-badge">2.6.2 में नया</span></h2>
    <p>किसी विक्रेता के पृष्ठ पर <strong>Action Plan</strong> टैब साइबर टीम को उस विक्रेता के विरुद्ध अनुवर्ती काम शेड्यूल करने देता है &mdash; विक्रेता से संपर्क करें, एक और मूल्यांकन भेजें, वार्षिक समीक्षा बाध्य करें &mdash; एक नियत तिथि, स्वामियों और स्थिति नोट के एक चालू सेट के साथ। एक दैनिक जॉब प्रत्येक क्रिया को उसकी तिथि आने पर फायर करती है और उसे एक ट्रैक किए गए to-do में बदल देती है।</p>
    <p><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Onboarding</span> &rarr; <span class="menu-label">My Vendors</span> से एक विक्रेता खोलें, फिर <strong>Action Plan</strong> टैब पर क्लिक करें। यह टैब <strong>Administrators</strong> और <strong>Cyber TPRM</strong> उपयोगकर्ताओं के लिए उपलब्ध है।</p>

    <h3>एक क्रिया शेड्यूल करना</h3>
    <ol class="steps">
        <li><strong>Action Plan</strong> टैब पर, <span class="btn-label">+ Create Action</span> पर क्लिक करें।</li>
        <li><span class="field-label">Action</span> चुनें: <strong>Contact Vendor</strong>, <strong>Contact Stakeholder</strong>, <strong>Send Assessment</strong>, या <strong>Force Annual Review</strong>। (यदि आप <strong>Send Assessment</strong> चुनते हैं, तो एक <span class="field-label">Vendor Assessment</span> पिकर दिखाई देता है ताकि आप चुन सकें कि कौन सा टेम्पलेट भेजना है।)</li>
        <li><span class="field-label">Due Date</span> सेट करें &mdash; वह दिन जब क्रिया को फायर होना चाहिए।</li>
        <li><span class="field-label">Assign to (Cyber TPRM)</span> के अंतर्गत, एक या अधिक Cyber TPRM स्वामियों को टिक करें। (यदि कोई नहीं है, तो क्रिया विक्रेता के stakeholder पर वापस चली जाती है।)</li>
        <li>वैकल्पिक रूप से <span class="field-label">Email assigned individuals when this action fires</span> टिक करें, और इसके बजाय विशिष्ट पतों पर भेजने के लिए <span class="field-label">Notification email addresses</span> का उपयोग करें &mdash; अल्पविराम से अलग। असाइनियों के अपने खाता ईमेल का उपयोग करने के लिए इसे खाली छोड़ दें।</li>
        <li>एक <span class="field-label">Description</span> लिखें (यह बनने वाले to-do में ले जाया जाता है), फिर <span class="btn-label">Create Action</span> पर क्लिक करें।</li>
    </ol>

    <h3>जब एक क्रिया फायर होती है तो क्या होता है</h3>
    <p>प्रत्येक क्रिया एक बार फायर होती है, अपनी नियत तिथि पर या उसके बाद। फायर होने से एक लिंक किया गया <strong>Cyber To-Do</strong> बनता है जो इस Action Plan टैब पर वापस deep-link करता है, क्रिया को अंजाम देता है (<strong>Send Assessment</strong> के लिए यह विक्रेता को प्रश्नावली ईमेल करता है; <strong>Force Annual Review</strong> के लिए यह वार्षिक समीक्षा को देय चिह्नित करता है), और &mdash; यदि आपने इसे सक्षम किया है &mdash; स्वामियों या आपके द्वारा सूचीबद्ध पतों को ईमेल करता है।</p>

    <h3>क्रिया स्थितियाँ</h3>
    <p>एक क्रिया इन स्थितियों से गुजरती है:</p>
    <p><span class="status-label">Pending</span> &rarr; <span class="status-label">In Progress</span> (फायर होने पर स्वचालित रूप से सेट) &rarr; <span class="status-label">Completed</span>, या <span class="status-label">Problem</span> यदि फायर होने पर कुछ गलत हुआ, या <span class="status-label">Cancelled</span> यदि आप इसे फायर होने से पहले रद्द करते हैं। आप स्वयं किसी भी समय स्थिति बदल सकते हैं; दैनिक जॉब कभी भी आपके द्वारा सेट की गई स्थिति को अधिलेखित नहीं करती।</p>

    <h3>स्थिति नोट</h3>
    <p>काम आगे बढ़ने पर दिनांकित <strong>Status Notes</strong> जोड़ने के लिए एक क्रिया खोलें। एक नोट टाइप करें और <span class="btn-label">Add Note</span> पर क्लिक करें। आप अपने स्वयं के नोट संपादित या हटा सकते हैं; प्रशासक किसी के भी संपादित या हटा सकते हैं। प्रत्येक create, edit, और delete ऑडिट-लॉग किया जाता है।</p>

    <div class="callout callout-info">
        <strong>&ldquo;Vendor Remediation Schedule&rdquo; जॉब।</strong> देय क्रियाओं को फायर करने वाली दैनिक जॉब को <strong>Vendor Remediation Schedule</strong> कहा जाता है और यह डिफ़ॉल्ट रूप से हर दिन <strong>सुबह 7:00 बजे</strong> चलती है। प्रशासक इसे <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Scheduler</span> पृष्ठ पर सक्षम, अक्षम या पुनः-समय निर्धारित कर सकते हैं। यदि यह बंद रही है, तो अगली बार चलने पर यह पकड़ बना लेती है, इस बीच देय हुई हर चीज़ को फायर करती है।
    </div>
</div>

<div class="doc-section" id="tprm-srs">
    <h2>Security Risk Scorecard (SRS)</h2>
    <p>SRS DNS कॉन्फ़िगरेशन, SSL/TLS, ईमेल सुरक्षा (SPF, DKIM, DMARC), खुले पोर्ट और अन्य तकनीकी संकेतकों के आधार पर प्रत्येक विक्रेता के लिए एक स्वचालित, बाहरी सुरक्षा स्कोर प्रदान करता है।</p>
    <p><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Security Risk Scorecard</span> पर जाएं।</p>
</div>

<div class="doc-section" id="tprm-fair">
    <h2>FAIR Analysis</h2>
    <p><strong>FAIR</strong> (Factor Analysis of Information Risk) एक मात्रात्मक जोखिम मॉडल है जो किसी विक्रेता को शामिल करने वाली सुरक्षा घटना से संभावित वित्तीय नुकसान का अनुमान लगाता है।</p>
    <p>विश्लेषण बनाने और देखने के लिए <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">FAIR Analysis</span> पर जाएं।</p>
</div>

<div class="doc-section" id="tprm-fourth-party">
    <h2>4th Party Risk</h2>
    <p>उन विक्रेताओं को ट्रैक करें जिन पर <em>आपके विक्रेता</em> निर्भर करते हैं। यदि आपका क्लाउड प्रदाता डेटा स्टोरेज के लिए एक उपठेकेदार का उपयोग करता है, तो वह एक 4th-party जोखिम है। साइडबार से आप <span class="menu-label">4th Party Risk</span> (technology concentration), <span class="menu-label">CVE Search</span>, और <span class="menu-label">Subprocessors</span> खोल सकते हैं। यह प्रशासकों और Cyber TPRM उपयोगकर्ताओं के लिए उपलब्ध है; लेखापरीक्षक देख सकते हैं लेकिन कार्य नहीं कर सकते।</p>

    <h3>Subprocessor concentration <span class="new-badge">2.6.2 में नया</span></h3>
    <p><strong>Subprocessor Concentration</strong> दृश्य देखने के लिए <span class="menu-label">Subprocessors</span> खोलें: हर subprocessor जिसे आपके विक्रेताओं ने घोषित किया है, और आपके कितने विक्रेता प्रत्येक का उपयोग करते हैं। कई विक्रेताओं में साझा किया गया एक subprocessor हाइलाइट किया जाता है &mdash; वह साझा निर्भरता आपूर्ति-श्रृंखला concentration जोखिम है। (Subprocessors को किसी विक्रेता में उस विक्रेता के विवरण पृष्ठ से जोड़ा जाता है।)</p>

    <h3>किसी subprocessor का उपयोग करने वाले सभी को मूल्यांकन भेजें <span class="new-badge">2.6.2 में नया</span></h3>
    <p>जब एक subprocessor जोखिम केंद्रित करता है, तो आप एक क्रिया में उस पर निर्भर विक्रेताओं का सर्वेक्षण कर सकते हैं:</p>
    <ol class="steps">
        <li>Subprocessors सूची पर, उस subprocessor की पंक्ति पर <span class="btn-label">Send Assessment</span> पर क्लिक करें।</li>
        <li>विक्रेता पिकर में, चुनें कि उस subprocessor का उपयोग करने वाले किन विक्रेताओं को मूल्यांकन मिलना चाहिए (या <span class="field-label">Select All Visible</span>), फिर जारी रखें।</li>
        <li>एक <span class="field-label">Assessment Template</span> और एक <span class="field-label">Expires In</span> विंडो (14, 30, 60, या 90 दिन) चुनें, फिर <span class="btn-label">Assign Assessment</span> पर क्लिक करें।</li>
    </ol>
    <p>प्रत्येक चयनित विक्रेता को प्रश्नावली (एक request-for-information) ईमेल की जाती है, और एक अनुस्मारक ट्रैक किया जाता है ताकि अनुवर्ती स्वचालित रूप से जाएं। फ़ाइल पर कोई ईमेल न रखने वाले विक्रेता छोड़ दिए जाते हैं, और कोई भी विफल होने वाला send अनुस्मारक जॉब द्वारा पुनः प्रयास किया जाता है। वही <strong>Assign Assessment</strong> प्रवाह technology-concentration और CVE दृश्यों से भी उपलब्ध है।</p>
</div>

<div class="doc-section" id="shadow-saas-requests">
    <h2>शैडो SaaS अनुरोध विधि <span class="new-badge">New in 2.6.2</span></h2>
    <p>डिफ़ॉल्ट रूप से, जब कोई Shadow SaaS अनुप्रयोग खारिज किया जाता है, तो औचित्य Grip के अंदर संभाला जाता है। FairTPRM अनुरोध विधि सक्षम होने पर, उपयोगकर्ता सीधे FairTPRM के भीतर बर्खास्तगी औचित्य सबमिट करते हैं -- प्लेटफ़ॉर्म छोड़ने की कोई आवश्यकता नहीं।</p>
    <h3>FairTPRM अनुरोध सक्षम करना</h3>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> पर जाएं और <span class="field-label">Request Method</span> को <strong>FairTPRM</strong> पर सेट करें। Save करें।</p>
    <h3>यह कैसे काम करता है</h3>
    <ul>
        <li>Shadow SaaS अनुप्रयोग पंक्तियों पर <strong>Request Dismissal</strong> बटन दिखाई देता है।</li>
        <li>उपयोगकर्ता एक औचित्य और वैकल्पिक समाप्ति तिथि भरते हैं, फिर सबमिट करते हैं।</li>
        <li>व्यवस्थापक <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">Requests</span> के अंतर्गत लंबित अनुरोधों की समीक्षा करते हैं।</li>
        <li><strong>Approve</strong> -- FairTPRM में ऐप खारिज करता है और निर्णय Grip पर वापस सिंक करता है।</li>
        <li><strong>Reject</strong> -- ऐप दृश्यमान रखता है (कोई Grip सिंक नहीं)।</li>
        <li><strong>Deny</strong> -- ऐप को अस्वीकृत के रूप में चिह्नित करता है और Grip पर वापस सिंक करता है।</li>
    </ul>
    <div class="callout callout-info">
        स्वीकृत और अस्वीकृत निर्णय स्वचालित रूप से Grip पर वापस सिंक होते हैं। रिमाइंडर क्रॉन एक अलग प्राप्तकर्ता फ़ील्ड का उपयोग करता है -- अनुरोध प्रवाह से विक्रेता संपर्क ईमेल सेट न करें।
    </div>
</div>

<div class="doc-section" id="shadow-saas-privacy-alerts">
    <h2>शैडो SaaS गोपनीयता अलर्ट <span class="new-badge">New in 2.6.2</span></h2>
    <p>गोपनीयता जोखिम वृद्धि अलर्ट कॉन्फ़िगर करने के लिए <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email</span> &rarr; <span class="menu-label">Shadow SaaS</span> टैब पर जाएं।</p>
    <p>सक्षम होने पर, जब किसी अनुप्रयोग की AI-मूल्यांकित गोपनीयता जोखिम रेटिंग बढ़ती है तो प्राप्तकर्ताओं की सूची को एक ईमेल अधिसूचना भेजी जाती है। आप चुन सकते हैं:</p>
    <ul>
        <li><strong>Any rise</strong> -- जब भी रेटिंग बढ़े अलर्ट करें (जैसे, Low से Medium, या Medium से High)।</li>
        <li><strong>To High only</strong> -- केवल तब अलर्ट करें जब रेटिंग High पर पहुंचे।</li>
    </ul>
    <p>प्राप्तकर्ता ईमेल पतों की अल्पविराम-विभाजित सूची के रूप में दर्ज किए जाते हैं। यह उन सुरक्षा टीमों के लिए उपयोगी है जो किसी Shadow SaaS ऐप की गोपनीयता जोखिम के बिगड़ने पर सक्रिय अधिसूचना चाहती हैं।</p>
</div>

<div class="doc-section" id="tprm-shadow-saas">
    <h2>Shadow SaaS खोज</h2>
    <p>अपने संगठन में उपयोग किए जा रहे SaaS एप्लिकेशन खोजें जिन्हें औपचारिक रूप से अनुमोदित या मूल्यांकन नहीं किया गया हो। <span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Modules</span> &rarr; <span class="menu-label">Shadow SaaS</span> पर जाएं। v2.6.2 में यह सूची <a href="#shadow-saas-grip">Grip</a> या <a href="#shadow-saas-hero">Hero</a> Shadow SaaS एकीकरण द्वारा स्वचालित रूप से भरी जा सकती है, और अनुचित ऐप्स को <a href="#zscaler">Zscaler</a> में ब्लॉक किया जा सकता है।</p>
</div>


<!-- ================================================================
     VENDOR ONBOARDING & PROCUREMENT (NEW IN 2.6.2)
     ================================================================ -->
<div class="doc-section" id="onboarding-workflow">
    <h2>विक्रेता ऑनबोर्डिंग &amp; Procurement Onboarding <span class="new-badge">2.6.2 में नया</span></h2>
    <p>एक <strong>vendor onboarding request</strong> वह तरीका है जिससे एक नया विक्रेता प्लेटफ़ॉर्म में प्रवेश करता है। यह पहले मसौदे से अंतिम निर्णय तक कई <strong>स्थितियों</strong> से गुजरता है। इससे पहले कि साइबर टीम किसी विक्रेता की समीक्षा करे, विक्रेता को पहले <strong>आपकी खरीद प्रक्रिया के माध्यम से ऑनबोर्ड किया जाना चाहिए</strong> और उसके पास एक वैध <strong>Vendor ID (VID)</strong> होनी चाहिए। यह अनुभाग बताता है क्यों, और यह बिल्कुल कैसे काम करता है।</p>

    <h3>ऑनबोर्डिंग यात्रा (स्थितियाँ)</h3>
    <table class="doc-table">
        <tr><th>स्थिति</th><th>इसका क्या अर्थ है</th></tr>
        <tr><td><span class="status-label">Draft</span></td><td>अनुरोध भरा जा रहा है। इसे अभी समीक्षा के लिए नहीं भेजा गया है।</td></tr>
        <tr><td><span class="status-label">Submitted</span></td><td>अनुरोध सबमिशन जांच पास कर गया और साइबर टीम को भेजा गया है।</td></tr>
        <tr><td><span class="status-label">In Review</span></td><td>साइबर टीम विक्रेता की समीक्षा कर रही है।</td></tr>
        <tr><td><span class="status-label">AI Review</span></td><td>विक्रेता की सेवाएं AI का उपयोग करती हैं और यह समर्पित AI समीक्षा चरण में है (देखें <a href="#ai-review">AI Review</a>)।</td></tr>
        <tr><td><span class="status-label">Evaluation</span></td><td>विक्रेता का परीक्षण या मूल्यांकन किया जा रहा है।</td></tr>
        <tr><td><span class="status-label">Approved</span></td><td>विक्रेता को अनुमोदित किया गया है और ऑनबोर्ड किया गया है।</td></tr>
        <tr><td><span class="status-label">Rejected</span></td><td>विक्रेता को अनुमोदित नहीं किया गया।</td></tr>
        <tr><td><span class="status-label">Inactive</span></td><td>विक्रेता अब सक्रिय नहीं है।</td></tr>
    </table>

    <h3>अपने विक्रेता अनुरोध खोजना</h3>
    <p><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Stakeholders</span> &rarr; <span class="menu-label">Vendor Onboarding</span> पर जाएं। आपको उनकी स्थिति, टियर, सुरक्षा स्कोर (SRS), और त्वरित क्रियाओं (View, Edit) के साथ विक्रेताओं की एक खोज योग्य सूची दिखाई देगी। सूची को सीमित करने के लिए शीर्ष पर फ़िल्टर पिल्स का उपयोग करें (उदाहरण के लिए <strong>All</strong>, <strong>Approved</strong>, <strong>Review</strong>)। एक नया विक्रेता शुरू करने के लिए <span class="btn-label">+ New Request</span> का उपयोग करें।</p>
    <figure class="doc-figure">
        <img src="app/docs/vendor-onboarding-list.png" alt="Vendor Onboarding Requests list" loading="lazy">
        <figcaption><strong>Vendor Onboarding सूची।</strong> खोज, फ़िल्टर पिल्स और प्रति-विक्रेता क्रियाएं। <strong>Review</strong> फ़िल्टर पिल एक एकल दृश्य है जो <em>In Review</em> और <em>AI Review</em> दोनों विक्रेताओं को जोड़ता है।</figcaption>
    </figure>

    <h3 id="procurement-onboarding">समीक्षा से पहले प्रत्येक विक्रेता को जिन दो चीज़ों की आवश्यकता है</h3>
    <p>एक विक्रेता खोलें और <strong>Vendor Information</strong> कार्ड देखें। दो फ़ील्ड यह नियंत्रित करते हैं कि विक्रेता को साइबर समीक्षा के लिए सबमिट किया जा सकता है या नहीं:</p>
    <ul>
        <li><strong>Procurement Onboarding</strong> &mdash; एक Yes/No फ़ील्ड जो प्रश्न का उत्तर देता है <em>"क्या इस विक्रेता ने Procurement Onboarding पूरी कर ली है?"</em> इसे <strong>Yes</strong> पर सेट किया जाना चाहिए।</li>
        <li><strong>Vendor ID (VID)</strong> &mdash; आपके खरीद प्रणाली द्वारा विक्रेता को असाइन किया गया 4&ndash;8 अंकीय पहचानकर्ता। यह एक वैध 4&ndash;8 अंकीय संख्या होनी चाहिए।</li>
    </ul>
    <figure class="doc-figure">
        <img src="app/docs/vendor-info-card.png" alt="Vendor Information card showing Procurement Onboarding and Vendor ID fields" loading="lazy">
        <figcaption><strong>Vendor Information कार्ड।</strong> विक्रेता सबमिट होने से पहले <strong>Vendor ID (VID)</strong> और procurement-onboarding फ़ील्ड दोनों भरे होने चाहिए। <em>नोट:</em> पहले के रिलीज़ से अपग्रेड किए गए इंस्टेंस पर यह फ़ील्ड अभी भी <strong>"VSU Onboarded"</strong> पढ़ सकती है; v2.6.2 में इसे <strong>"Procurement Onboarding"</strong> लेबल किया गया है &mdash; यह वही फ़ील्ड है।</figcaption>
    </figure>

    <h3>समीक्षा के लिए विक्रेता सबमिट करना</h3>
    <ol class="steps">
        <li><span class="menu-label">Vendor Onboarding</span> सूची से विक्रेता खोलें (अनुरोध <strong>Draft</strong> में होना चाहिए)।</li>
        <li><strong>Vendor Information</strong> कार्ड में, <span class="field-label">Procurement Onboarding</span> को <strong>Yes</strong> पर सेट करें और एक वैध <span class="field-label">Vendor ID (VID)</span> (4&ndash;8 अंक) दर्ज करें। अपने परिवर्तन सहेजें।</li>
        <li><span class="btn-label">Submit for Review</span> पर क्लिक करें। आपसे पुष्टि करने के लिए कहा जाएगा: <em>"Submit this vendor for review? The vendor must have a valid VID and be onboarded at VSU."</em></li>
        <li>यदि दोनों जांच पास होती हैं, तो स्थिति <strong>Submitted</strong> में बदल जाती है और साइबर टीम को सूचित किया जाता है।</li>
    </ol>
    <div class="callout callout-danger">
        <strong>यदि सबमिशन ब्लॉक हो,</strong> तो आपको इनमें से एक संदेश दिखाई देगा:
        <ul style="margin:8px 0 0;">
            <li>"Cannot submit: Vendor must be onboarded at VSU before submission. Please complete the onboarding assessment with VSU details." &rarr; <strong>Procurement Onboarding</strong> को <strong>Yes</strong> पर सेट करें।</li>
            <li>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits). Please complete the onboarding assessment with the VSU Vendor ID." &rarr; एक वैध 4&ndash;8 अंकीय <strong>Vendor ID</strong> दर्ज करें।</li>
        </ul>
        यह नियम क्यों मौजूद है इसके लिए <a href="#troubleshooting">Troubleshooting</a> देखें।
    </div>
</div>

<div class="doc-section" id="custom-onboarding">
    <h2>कस्टम ऑनबोर्डिंग फ़ील्ड &amp; Custom Data टैब <span class="new-badge">2.6.2 में नया</span></h2>
    <p>मानक विक्रेता फ़ील्ड (नाम, डोमेन, टियर, VAT, इत्यादि) अधिकांश जरूरतों को कवर करते हैं, लेकिन हर संगठन कुछ अतिरिक्त ट्रैक करता है। v2.6.2 में एक ऑनबोर्डिंग टेम्पलेट <strong>कस्टम फ़ील्ड</strong> परिभाषित कर सकता है जिनका कोई मानक विक्रेता कॉलम नहीं है। उनके मान प्रति विक्रेता कैप्चर किए जाते हैं और विक्रेता के <strong>Custom Data</strong> टैब पर दिखाए जाते हैं।</p>

    <h3>कस्टम मान कहाँ रहते हैं: Custom Data टैब</h3>
    <p>एक विक्रेता खोलें (<span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Vendor Onboarding</span> &rarr; <span class="menu-label">My Vendors</span> &rarr; एक विक्रेता खोलें)। यदि विक्रेता का ऑनबोर्डिंग टेम्पलेट कोई कस्टम फ़ील्ड परिभाषित करता है, तो अन्य विक्रेता टैब के साथ एक <strong>Custom Data</strong> टैब दिखाई देता है, जिसमें फ़ाइल पर कितने कस्टम मान हैं इसकी गणना होती है। टैब तब तक केवल-पढ़ने योग्य है जब तक आप <span class="btn-label">Edit</span> पर क्लिक नहीं करते; अपने परिवर्तन करें और <span class="btn-label">Save Custom Data</span> पर क्लिक करें। फ़ील्ड उनके टेम्पलेट सेक्शन के अनुसार समूहीकृत होते हैं। जिन उपयोगकर्ताओं को किसी फ़ील्ड को देखने की अनुमति है लेकिन संपादित करने की नहीं, वे इसे <em>(view only)</em> चिह्नित देखते हैं।</p>

    <h3>एक कस्टम फ़ील्ड परिभाषित करना (प्रशासक)</h3>
    <p>एक कस्टम फ़ील्ड बस एक <strong>Onboarding</strong>-श्रेणी टेम्पलेट पर एक प्रश्न है जिसका <span class="field-label">Field Name</span> ऐसा है जो एक अंतर्निहित विक्रेता कॉलम <em>नहीं</em> है। दो चरण हैं, दोनों Admin Portal में:</p>
    <ol class="steps">
        <li><strong>फ़ील्ड नाम पंजीकृत करें।</strong> <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span> पर जाएं, <span class="btn-label">+ Add Field</span> पर क्लिक करें, और अपना कस्टम फ़ील्ड जोड़ें (छोटे अक्षर, संख्याएं और अंडरस्कोर; जैसे <code>data_residency_region</code>)। एक कॉलम प्रकार (text, number, date, आदि) और <span class="field-label">Onboarding</span> श्रेणी चुनें।</li>
        <li><strong>एक प्रश्न जोड़ें जो इससे मैप हो।</strong> <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Template Builder</span> में, अपना ऑनबोर्डिंग टेम्पलेट खोलें, एक प्रश्न जोड़ें, और उसका <span class="field-label">Field Name</span> उस फ़ील्ड पर सेट करें जिसे आपने अभी पंजीकृत किया है। देखें <a href="#admin-templates">Assessment Template Builder</a>।</li>
    </ol>

    <h3>समृद्ध उत्तरों के लिए नए फ़ील्ड प्रकार <span class="new-badge">2.6.2 में नया</span></h3>
    <p>मौजूदा text, number, date, dropdown, और radio प्रकारों से परे, प्रश्न (कस्टम या मानक) अब इनका उपयोग कर सकते हैं:</p>
    <table class="doc-table">
        <tr><th>प्रकार</th><th>विक्रेता क्या देखता है</th></tr>
        <tr><td><strong>Checkboxes</strong></td><td>एक multi-select सूची &mdash; लागू होने वाला हर विकल्प टिक करें।</td></tr>
        <tr><td><strong>Button Group (Multi)</strong></td><td>वही multi-select, टॉगल बटन की एक पंक्ति के रूप में दिखाया गया।</td></tr>
        <tr><td><strong>Phone</strong></td><td>देश-कोड &amp; फ्लैग पिकर वाला एक फ़ोन नंबर (देखें <a href="#question-types">Phone &amp; VAT प्रश्न प्रकार</a>)।</td></tr>
        <tr><td><strong>VAT Number</strong></td><td>डबल एंट्री और लाइव VIES सत्यापन वाला एक EU VAT नंबर (देखें <a href="#question-types">Phone &amp; VAT प्रश्न प्रकार</a>)।</td></tr>
    </table>
    <p>एकल-चयन समकक्ष (<strong>Dropdown</strong>, <strong>Radio Buttons</strong>, <strong>Button Group</strong>) अभी भी उपलब्ध हैं। Multi-select प्रकारों को एक <span class="field-label">Options</span> सूची (प्रति पंक्ति एक) की आवश्यकता होती है।</p>

    <h3>कौन एक फ़ील्ड देख और संपादित कर सकता है यह नियंत्रित करना (भूमिका-आधारित गेटिंग) <span class="new-badge">2.6.2 में नया</span></h3>
    <p>ऑनबोर्डिंग टेम्पलेट पर, प्रत्येक <strong>कस्टम</strong> सेक्शन और प्रश्न दो भूमिका नियंत्रण रखता है, ताकि आप संवेदनशील फ़ील्ड को उन लोगों से दूर रख सकें जिन्हें उन्हें नहीं देखना चाहिए:</p>
    <ul>
        <li><span class="field-label">Visible to Roles</span> &mdash; कौन सी भूमिकाएं फ़ील्ड <em>देख</em> सकती हैं।</li>
        <li><span class="field-label">Visible and Editable Roles</span> &mdash; कौन सी भूमिकाएं इसे <em>संपादित</em> कर सकती हैं।</li>
    </ul>
    <div class="callout callout-info">
        <strong>कस्टम फ़ील्ड डिफ़ॉल्ट रूप से निजी होते हैं।</strong> एक मानक प्रश्न के विपरीत, एक कस्टम फ़ील्ड तब तक छुपा रहता है जब तक आप एक भूमिका प्रदान नहीं करते। जब तक कोई भूमिका प्रदान नहीं की जाती, केवल super administrators इसे देख या संपादित कर सकते हैं। जिस फ़ील्ड को एक दर्शक को देखने की अनुमति नहीं है, उसे उस व्यक्ति के लिए Custom Data टैब, विक्रेता पृष्ठ, CSV निर्यात और API से बाहर छोड़ दिया जाता है। (यह grant-only डिफ़ॉल्ट कस्टम फ़ील्ड पर लागू होता है; मानक ऑनबोर्डिंग प्रश्न इस तरह कभी गेट नहीं किए जाते।)
    </div>
    <p>किसी व्यक्ति द्वारा एक प्रश्न देखने से पहले सेक्शन के grant और प्रश्न के grant दोनों को उस व्यक्ति को अनुमति देनी चाहिए, इसलिए आप एक पूरा सेक्शन या उसके भीतर सिर्फ व्यक्तिगत फ़ील्ड छुपा सकते हैं।</p>

    <h3>निर्यात और API में कस्टम मान</h3>
    <ul>
        <li><strong>CSV निर्यात।</strong> <span class="menu-label">Vendor Onboarding</span> सूची पर, <span class="btn-label">Export CSV</span> (प्रशासक और Cyber TPRM) अब मानक कॉलम के साथ-साथ प्रति कस्टम फ़ील्ड एक कॉलम जोड़ता है, जिसका नाम <code>custom:&lt;field_name&gt;</code> है।</li>
        <li><strong>REST API.</strong> एकल-विक्रेता प्रतिक्रिया (<code>GET /vendors/{id}</code>) में एक <code>custom_onboarding_data</code> array शामिल है; प्रत्येक प्रविष्टि में <code>field_name</code>, <code>label</code>, <code>value</code>, <code>type</code>, <code>section</code>, और <code>template_name</code> हैं।</li>
    </ul>
    <p>दोनों Custom Data टैब के समान स्थान से पढ़ते हैं और समान भूमिका-आधारित दृश्यता का सम्मान करते हैं &mdash; जिस फ़ील्ड को कॉलर (या API कुंजी का स्वामी) नहीं देख सकता उसे रिक्त या छोड़ दिया जाता है।</p>
</div>

<div class="doc-section" id="ai-review">
    <h2>विक्रेताओं के लिए AI Review <span class="new-badge">2.6.2 में नया</span></h2>
    <p>कुछ विक्रेता ऐसी सेवाएं प्रदान करते हैं जो कृत्रिम बुद्धिमत्ता का उपयोग करती हैं। इन विक्रेताओं में अलग-अलग जोखिम हो सकते हैं, इसलिए v2.6.2 समीक्षा प्रक्रिया के दौरान उन्हें अलग से ट्रैक करने के लिए एक समर्पित <strong>AI Review</strong> स्थिति जोड़ता है।</p>

    <h3>एक विक्रेता AI Review में कैसे प्रवेश करता है</h3>
    <p><strong>Vendor Information</strong> कार्ड पर एक <span class="field-label">Services Use AI</span> फ़ील्ड है। जब इसे <strong>Yes</strong> पर सेट किया जाता है, तो एक अधिकृत समीक्षक (एक <strong>Cyber TPRM</strong> उपयोगकर्ता या <strong>Administrator</strong>, विक्रेता संपादित करते समय) उस फ़ील्ड के ठीक नीचे एक <span class="btn-label">Force AI Review</span> लिंक देखता है।</p>
    <ol class="steps">
        <li>विक्रेता खोलें और पुष्टि करें कि <span class="field-label">Services Use AI</span> <strong>Yes</strong> पर सेट है।</li>
        <li><span class="btn-label">Force AI Review</span> पर क्लिक करें। संकेत की पुष्टि करें: <em>"Force this vendor into AI Review?"</em></li>
        <li>विक्रेता की स्थिति <strong>AI Review</strong> में बदल जाती है।</li>
    </ol>
    <div class="callout callout-info">
        <strong>लिंक क्यों नहीं दिख सकता?</strong> <strong>Force AI Review</strong> लिंक केवल तभी दिखता है जब (1) आपके पास अनुमोदित करने की अनुमति है, (2) आप संपादन मोड में हैं, (3) <strong>Services Use AI</strong> <strong>Yes</strong> है, और (4) विक्रेता पहले से AI Review में नहीं है। यदि <strong>Services Use AI</strong> "No" है, तो आपको संदेश दिखाई देगा <em>"AI Review can only be forced for vendors whose services use AI."</em></p>
    </div>
    <p><a href="#procurement-cyber-status">Procurement Cyber Status</a> पृष्ठ पर और विक्रेता सूची के <strong>Review</strong> फ़िल्टर पर, <strong>In Review</strong> और <strong>AI Review</strong> में विक्रेता एक साथ दिखाए जाते हैं &mdash; इसलिए समीक्षा में कुछ भी कभी छुपाया नहीं जाता सिर्फ इसलिए कि इसे AI के साथ समीक्षा किया जा रहा है।</p>
</div>

<div class="doc-section" id="procurement-cyber-status">
    <h2>Procurement Cyber Status <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>Cyber Status</strong> पृष्ठ <strong>खरीद टीम</strong> को एक सरल, हमेशा-वर्तमान दृश्य देता है कि साइबर टीम किन विक्रेताओं की समीक्षा कर रही है और प्रत्येक पर नवीनतम क्या है &mdash; पूर्ण सुरक्षा टूलिंग तक पहुंच की आवश्यकता के बिना। साइबर टीम संक्षिप्त, दिनांकित अपडेट पोस्ट करती है; खरीद यहाँ (और एक साप्ताहिक ईमेल में) उन्हें पढ़ती है।</p>
    <p><span class="menu-label">TPRM Module</span> &rarr; <span class="menu-label">Procurement</span> &rarr; <span class="menu-label">Cyber Status</span> से इसे खोलें। यह <strong>Procurement</strong>, <strong>Cyber TPRM</strong>, और <strong>Administrator</strong> उपयोगकर्ताओं के लिए उपलब्ध है।</p>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status.png" alt="Procurement Cyber Status page" loading="lazy">
        <figcaption><strong>Procurement &rarr; Cyber Status.</strong> हर उस विक्रेता को सूचीबद्ध करता है जिसकी स्थिति <em>In Review</em> या <em>AI Review</em> है, अपडेट की संख्या और नवीनतम अपडेट की तिथि के साथ। जब कोई विक्रेता समीक्षा में नहीं होता तो तालिका को "No vendors in review" संदेश से बदल दिया जाता है।</figcaption>
    </figure>

    <h3>एक विक्रेता का अपडेट इतिहास पढ़ना</h3>
    <ol class="steps">
        <li><strong>Vendors in Review</strong> तालिका में एक विक्रेता का नाम क्लिक करें।</li>
        <li><strong>Procurement Update History</strong> पैनल खुलता है, जो नवीनतम-पहले प्रत्येक अपडेट दिखाता है: दिनांक और समय, किसने लिखा, उस समय विक्रेता की स्थिति, और नोट स्वयं।</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/procurement-cyber-status-updates.png" alt="Procurement Update History for a vendor in review" loading="lazy">
        <figcaption><strong>एक विक्रेता का अपडेट इतिहास।</strong> एक विक्रेता नाम क्लिक करने से उसका <strong>Procurement Update History</strong> खुलता है। प्रत्येक प्रविष्टि दिनांक और समय, लेखक, नोट लिखे जाने पर विक्रेता की स्थिति के लिए एक बैज और साइबर टीम का नोट दिखाती है &mdash; ताकि खरीद देख सके कि प्रत्येक समीक्षा कहाँ खड़ी है। लंबे इतिहास <em>Show&nbsp;per&nbsp;page</em> नियंत्रण के साथ पेज किए जाते हैं।</figcaption>
    </figure>

    <h3>साइबर समीक्षकों के लिए: खरीद को अपडेट पोस्ट करना</h3>
    <p>Cyber TPRM उपयोगकर्ता और एडमिन एक बार में एक या अधिक विक्रेताओं के लिए अपडेट पोस्ट कर सकते हैं:</p>
    <ol class="steps">
        <li><strong>Cyber Status</strong> पृष्ठ पर, प्रत्येक विक्रेता के बगल में चेकबॉक्स टिक करें जिसे आप अपडेट करना चाहते हैं।</li>
        <li><span class="btn-label">Provide Procurement with Update</span> पर क्लिक करें।</li>
        <li><strong>Provide Procurement with Update</strong> विंडो में, <span class="field-label">Update</span> बॉक्स में अपना नोट टाइप करें।</li>
        <li>वैकल्पिक रूप से <span class="field-label">Change status</span> का उपयोग करके विक्रेता(ओं) को आगे बढ़ाएं (उदाहरण के लिए <strong>Evaluation</strong>, <strong>Approved</strong>, या <strong>Rejected</strong> पर)। केवल एक नोट जोड़ने के लिए इसे <em>Keep current status</em> पर छोड़ दें।</li>
        <li><span class="btn-label">Save Update</span> पर क्लिक करें। अपडेट प्रत्येक चुने गए विक्रेता के विरुद्ध रिकॉर्ड किया जाता है।</li>
    </ol>

    <h3>साप्ताहिक खरीद डाइजेस्ट ईमेल</h3>
    <p>खरीद को बिना किसी के लॉग इन किए सूचित रखने के लिए, प्लेटफ़ॉर्म समीक्षा में प्रत्येक विक्रेता को उसके सबसे हालिया अपडेट के साथ सूचीबद्ध करने वाला एक <strong>साप्ताहिक डाइजेस्ट</strong> ईमेल कर सकता है। डिफ़ॉल्ट रूप से यह <strong>प्रत्येक सोमवार सुबह 7:00 बजे</strong> भेजा जाता है।</p>
    <ol class="steps">
        <li>एक प्रशासक <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span> पर जाता है और <strong>Procurement Update Digest</strong> विकल्प खोजता है।</li>
        <li>डाइजेस्ट <strong>चालू</strong> करें और एक या अधिक प्राप्तकर्ता ईमेल पते दर्ज करें (अल्पविराम से अलग)।</li>
        <li>सहेजें। आप इसे तुरंत परीक्षण करने के लिए <span class="btn-label">Send digest now</span> से एक तुरंत भी भेज सकते हैं।</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-scheduler.png" alt="Admin Scheduler showing the Procurement Update Digest job" loading="lazy">
        <figcaption><strong>Admin &rarr; Scheduler.</strong> <strong>Procurement Update Digest</strong> जॉब (सूची के नीचे) साप्ताहिक चलती है। Scheduler वह जगह है जहां एडमिन सभी स्वचालित जॉब सक्षम, अक्षम और समय निर्धारित करते हैं।</figcaption>
    </figure>
</div>

<!-- ================================================================
     INTEGRATIONS: GRIP + ZSCALER (NEW IN 2.6.2)
     ================================================================ -->
<div class="doc-section" id="shadow-saas-grip">
    <h2>Grip Shadow SaaS Integration <span class="new-badge">2.6.2 में नया</span></h2>
    <p>"Shadow SaaS" का अर्थ है क्लाउड ऐप जिन्हें कर्मचारी उपयोग करते हैं जिन्हें कभी औपचारिक रूप से अनुमोदित नहीं किया गया। <strong>Grip Security</strong> एक सेवा है जो इन ऐप्स को खोजती है। v2.6.2 में आप अपना Grip खाता कनेक्ट कर सकते हैं ताकि प्लेटफ़ॉर्म स्वचालित रूप से Grip द्वारा खोजे गए ऐप्स लाए &mdash; साथ में कितने लोग प्रत्येक का उपयोग करते हैं, एक जोखिम स्कोर और सुरक्षा अलर्ट &mdash; और उन्हें आपके <a href="#tprm-shadow-saas">Shadow SaaS</a> पृष्ठ पर सूचीबद्ध करें।</p>
    <p>इसे एक प्रशासक द्वारा <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> पर <strong>Grip</strong> टैब पर कॉन्फ़िगर किया जाता है। Grip दो Shadow SaaS प्रदाताओं में से एक है (दूसरा <a href="#shadow-saas-hero">Hero</a> है); एक समय में केवल एक सक्षम हो सकता है।</p>

    <h3>Grip कनेक्ट करना (चरण दर चरण)</h3>
    <ol class="steps">
        <li>Grip में, एक <strong>API token</strong> बनाएं और अपने tenant का बेस URL नोट करें (यह <code>/public/saas</code> में समाप्त होता है, उदाहरण के लिए <code>https://tenant.dep.grip.security/public/saas</code>)।</li>
        <li>प्लेटफ़ॉर्म में, <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> पर जाएं और <strong>Grip Security Connection</strong> कार्ड खोजें।</li>
        <li><span class="field-label">Enable Grip Security integration</span> टिक करें।</li>
        <li>अपना tenant URL <span class="field-label">Server (Tenant Base URL)</span> में और अपना token <span class="field-label">API Token</span> में पेस्ट करें।</li>
        <li><span class="btn-label">Save Configuration</span> पर क्लिक करें, फिर पुष्टि करने के लिए <span class="btn-label">Test Connection</span> पर क्लिक करें। एक सफलता संदेश इस तरह दिखता है <em>"Connected to Grip — sample returned 1 record(s)"</em>।</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/grip-card.png" alt="Grip Security Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Grip Security Connection.</strong> अपना tenant URL और API token दर्ज करें, सहेजें, फिर परीक्षण करें।</figcaption>
    </figure>

    <h3>इसे स्वचालित रूप से अद्यतन रखना</h3>
    <p>एक शेड्यूल पर सक्षम प्रदाता का डेटा ताज़ा करने के लिए साझा <strong>Scheduled Rehydration</strong> कार्ड (प्रदाता टैब के नीचे) का उपयोग करें। <span class="field-label">Enable scheduled rehydration</span> टिक करें और एक <span class="field-label">Schedule (cron expression)</span> दर्ज करें &mdash; उदाहरण के लिए रात 2&nbsp;बजे दैनिक के लिए <code>0 2 * * *</code>; कार्ड आपके टाइप किए गए का सादा-अंग्रेजी सारांश दिखाता है। जॉब स्वचालित रूप से सिस्टम शेड्यूलर में इंस्टॉल होती है (कोई मैनुअल सर्वर चरण नहीं) और पुनरारंभ के बाद भी जीवित रहती है। आप तुरंत ताज़ा करने के लिए <span class="btn-label">Run Now</span> भी क्लिक कर सकते हैं। वही शेड्यूल वर्तमान में सक्षम किसी भी प्रदाता (Grip या Hero) की सेवा करता है।</p>

    <h3>बाद में आप क्या देखेंगे</h3>
    <p>खोजे गए ऐप्स <span class="menu-label">Shadow SaaS</span> पृष्ठ पर <strong>Pending</strong> प्रविष्टियों के रूप में दिखाई देते हैं जिनमें एक जोखिम स्कोर (1&ndash;5 पैमाने पर दिखाया गया), श्रेणी और उपयोगकर्ताओं की संख्या है। वहाँ से आप एक ऐप को <strong>Allow</strong> कर सकते हैं (जो इसे एक विक्रेता के रूप में ऑनबोर्ड करना शुरू करता है), <strong>Deny</strong> करें (इसे अनुचित चिह्नित करें, और वैकल्पिक रूप से Zscaler में ब्लॉक करें), या <strong>Dismiss</strong> करें।</p>
    <figure class="doc-figure">
        <img src="app/docs/shadow-saas.png" alt="Shadow SaaS list page" loading="lazy">
        <figcaption><strong>Shadow SaaS पृष्ठ।</strong> अपने जोखिम और क्रियाओं के साथ खोजे गए और आयातित ऐप्स। विक्रेताओं के रूप में ऑनबोर्ड किए गए ऐप्स भविष्य के sync पर छोड़ दिए जाते हैं, और जो कुछ भी आप dismiss करते हैं वह dismissed रहता है।</figcaption>
    </figure>

    <h3>Live बनाम Local (कैश्ड) डेटा स्रोत <span class="new-badge">2.6.2 में नया</span></h3>
    <p>Grip Security Connection कार्ड पर, <span class="field-label">Data source</span> नियंत्रित करता है कि Grip पृष्ठ कहाँ से पढ़ते हैं:</p>
    <ul>
        <li><strong>Live</strong> &mdash; प्रत्येक पृष्ठ के लिए Grip API को कॉल करता है। हमेशा वर्तमान, लेकिन API पर भारी।</li>
        <li><strong>Local (Hydrated/cached)</strong> &mdash; प्लेटफ़ॉर्म के डेटाबेस में रखी गई Grip डेटा की प्रति से सेवा देता है। API पर हल्का। Local मोड में प्रत्येक sync उस प्रति को <strong>पूरी तरह ताज़ा</strong> करता है; sync के बीच पृष्ठ Grip को कॉल करने के बजाय स्नैपशॉट से सेवा देते हैं।</li>
    </ul>

    <h3>एक sync को देखना और नियंत्रित करना <span class="new-badge">2.6.2 में नया</span></h3>
    <p>जब एक sync चल रहा होता है, तो <strong>Last Sync</strong> कार्ड एक लाइव प्रगति रीडआउट दिखाता है &mdash; <em>&ldquo;Hydrating per-app rosters &mdash; NN% (D / T apps)&rdquo;</em> &mdash; एक <span class="btn-label">Stop Sync</span> बटन के ऊपर जो चल रहे रन को सहयोगात्मक रूप से रद्द करता है। स्थानीय रूप से परोसे गए Grip डेटा को पूरी तरह मिटाने के लिए, उसी कार्ड पर <span class="btn-label">Truncate Data</span> का उपयोग करें: यह Grip मिरर तालिकाओं, Shadow SaaS सूची पर Grip पंक्तियों, और विक्रेता रिकॉर्ड पर स्टैंप किए गए Grip टेलीमेट्री (SaaS Data टैब) को साफ़ करता है। आपका sync इतिहास रखा जाता है, और अगला sync Grip से सब कुछ फिर से हाइड्रेट करता है।</p>

    <h3>SecurityScorecard (SSC) रेटिंग <span class="new-badge">2.6.2 में नया</span></h3>
    <p>जब Grip कनेक्ट होता है, तो एक <strong>SSC</strong> कॉलम Shadow SaaS सूची पर और विक्रेता SRS सूची पर, और विक्रेता के SaaS Data टैब पर प्रत्येक ऐप या विक्रेता का <strong>SecurityScorecard</strong> अक्षर ग्रेड (A&ndash;F) दिखाता है। यह केवल तभी दिखाई देता है जब Grip सक्षम हो।</p>

    <h3>विक्रेता &ldquo;SaaS Data&rdquo; टैब <span class="new-badge">2.6.2 में नया</span></h3>
    <p>जब एक विक्रेता किसी Grip-खोजे गए ऐप से मेल खाता है, तो उस विक्रेता के पृष्ठ पर एक केवल-पढ़ने योग्य <strong>SaaS Data</strong> टैब दिखाई देता है, जो विक्रेता को छोड़े बिना sync के दौरान एकत्र किए गए Grip टेलीमेट्री को सामने लाता है: <strong>First Discovered</strong>, <strong>Active Accounts</strong> (प्रभावित-उपयोगकर्ता सूची में एक लिंक), <strong>Last Known Usage</strong>, ऐप वर्गीकरण, <strong>Security Scorecard</strong> ग्रेड, श्रेणी, AI गहराई, अनुपालन संकेत, और SAML/MFA समर्थन।</p>

    <h3>Grip breach alerts <span class="new-badge">2.6.2 में नया</span></h3>
    <p>Grip प्लेटफ़ॉर्म में सुरक्षा घटनाएं भी फीड कर सकता है। कनेक्शन कार्ड पर <span class="field-label">Flow Grip breach information into Breach / Cyber Alerts</span> टिक करें और Grip &ldquo;Security Incident Detected&rdquo; अलर्ट प्रत्येक sync पर आपकी <a href="#breach-alerts">Breach / Cyber Alerts</a> सूची में लिखे जाते हैं। (इसके लिए <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email Settings</span> के अंतर्गत Breach/Cyber Alerts सुविधा को सक्षम करने की भी आवश्यकता है।)</p>
    <div class="callout callout-info">
        <strong>व्यक्तिगत डेटा विश्राम में एन्क्रिप्ट किया जाता है।</strong> कैश्ड Grip डेटा में नाम, ईमेल पते और अन्य व्यक्तिगत विवरण डेटाबेस में एन्क्रिप्ट किए जाते हैं और केवल तभी डिक्रिप्ट किए जाते हैं जब ऐप में दिखाए जाते हैं या API द्वारा लौटाए जाते हैं। यह स्वचालित है और इसके लिए कोई कॉन्फ़िगरेशन आवश्यक नहीं है।
    </div>
</div>

<div class="doc-section" id="posture-management-role">
    <h2>Posture Management भूमिका (Grip) <span class="new-badge">2.6.2 में नया</span></h2>
    <p>Grip आपके कनेक्टेड SaaS टेनेंट की सुरक्षा सेटिंग्स की जांच करता है, उदाहरण के लिए एक Okta टेनेंट या एक Microsoft 365 टेनेंट, और परिणाम <span class="menu-label">Shadow SaaS</span> &rarr; <span class="menu-label">पोस्चर प्रबंधन</span> के अंतर्गत दिखाई देते हैं। <strong>Posture Management</strong> समूह आपको किसी को केवल <em>चुने हुए</em> टेनेंट के पोस्चर तक पहुंच देने की सुविधा देता है। उदाहरण के लिए, एक Okta प्रशासक प्लेटफ़ॉर्म में और कुछ भी देखे बिना Okta टेनेंट का पोस्चर देख सकता है। यह समूह केवल तभी उपलब्ध होता है जब <a href="#shadow-saas-grip">Grip इंटीग्रेशन</a> सक्षम हो।</p>

    <h3>एक Posture Management उपयोगकर्ता क्या देखता है</h3>
    <ul>
        <li>केवल अपने टेनेंट के लिए <strong>पोस्चर प्रबंधन</strong>: पोस्चर स्कोर, टेनेंट और सुरक्षा-डोमेन कार्ड, जांचों की सूची, और प्रत्येक जांच के निष्कर्ष। किसी अन्य टेनेंट की जांच नहीं खोली जा सकती।</li>
        <li>केवल अपने टेनेंट के लिए <strong>ITDR</strong> (पहचान खतरे)। Grip यह नहीं बताता कि कोई खतरा किस टेनेंट से आया, इसलिए कोई खतरा केवल तभी दिखाया जाता है जब उसी उत्पाद से ठीक एक कनेक्टेड टेनेंट हो (उदाहरण के लिए एक Azure AD खतरा और एकमात्र Microsoft 365 टेनेंट)। जो खतरा एक से अधिक टेनेंट का हो सकता है, वह उनसे छिपा रहता है।</li>
        <li>कोई अन्य Shadow SaaS पेज नहीं। जिस उपयोगकर्ता का एकमात्र समूह Posture Management है, वह साइन इन करने के बाद सीधे पोस्चर प्रबंधन पर जाता है।</li>
        <li>वे Grip से डेटा रीफ़्रेश नहीं कर सकते या स्वयं निष्कर्षों को छूट नहीं दे सकते; वे छूट का <strong>अनुरोध</strong> कर सकते हैं (नीचे देखें)।</li>
    </ul>
    <p>Administrator, Cyber TPRM और Auditor उपयोगकर्ता पहले की तरह ही हर टेनेंट को देखते रहते हैं।</p>

    <h3>टेनेंट पहुंच प्रदान करना (चरण दर चरण)</h3>
    <ol class="steps">
        <li><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> पर जाएं और उपयोगकर्ता की पंक्ति पर <span class="btn-label">समूह</span> बटन पर क्लिक करें।</li>
        <li><span class="field-label">Posture Management</span> टिक करें। समूहों के नीचे <strong>कनेक्टेड SaaS टेनेंट</strong> की एक सूची दिखाई देती है। ये वे टेनेंट हैं जिनके लिए Grip पोस्चर जांचें रिपोर्ट करता है, साथ में प्रत्येक टेनेंट का उत्पाद और जांचों की संख्या।</li>
        <li>वे टेनेंट टिक करें जिन्हें यह उपयोगकर्ता देख सकता है, उदाहरण के लिए <em>Okta SSPM</em> और <em>O365</em>।</li>
        <li><span class="btn-label">असाइनमेंट सहेजें</span> पर क्लिक करें। परिवर्तन गतिविधि लॉग में दर्ज किया जाता है।</li>
    </ol>
    <p>बाद में टेनेंट बदलने के लिए, वही डायलॉग खोलें और उन्हें टिक या अनटिक करें। उपयोगकर्ता को समूह से हटाने पर उनकी टेनेंट पहुंच भी हट जाती है। यदि कोई टेनेंट दिखाई नहीं देता, तो पहले एक Grip sync चलाएं: Grip द्वारा पोस्चर जांचें लौटाने के बाद टेनेंट सूचीबद्ध होते हैं।</p>

    <h3>छूट का अनुरोध करना और स्वीकृत करना</h3>
    <p>छूट का अर्थ है कि कोई निष्कर्ष एक स्वीकृत जोखिम है, इसलिए वह अब पोस्चर स्कोर के विरुद्ध नहीं गिना जाता। Posture Management उपयोगकर्ता इसका अनुरोध कर सकते हैं; केवल एक अनुमोदक ही इसे प्रदान कर सकता है।</p>
    <ol class="steps">
        <li>उपयोगकर्ता एक जांच खोलता है, निष्कर्ष टिक करता है, एक <span class="field-label">औचित्य</span> लिखता है, वैकल्पिक रूप से एक समाप्ति तिथि सेट करता है, और <span class="btn-label">चयनित के लिए छूट का अनुरोध करें</span> पर क्लिक करता है।</li>
        <li>निष्कर्ष <strong>अनुमोदन की प्रतीक्षा में</strong> दिखाते हैं। एक अनुरोध अभी कुछ नहीं बदलता: जांच की स्थिति बनी रहती है और स्कोर अपरिवर्तित रहता है। उपयोगकर्ता किसी लंबित अनुरोध को <span class="btn-label">वापस लें</span> कर सकता है।</li>
        <li>अनुमोदक (Administrator और Cyber TPRM) पोस्चर प्रबंधन पेज पर <strong>आपके अनुमोदन की प्रतीक्षा में छूट अनुरोध</strong> और साइडबार में पोस्चर प्रबंधन के बगल में एक संख्या देखते हैं। वे जांच खोलते हैं और <span class="btn-label">स्वीकृत करें</span> पर क्लिक करते हैं, या वैकल्पिक कारण के साथ <span class="btn-label">अस्वीकार करें</span> पर।</li>
        <li>स्वीकृति पर प्लेटफ़ॉर्म पहले पुष्टि करता है कि Grip अभी भी निष्कर्ष की रिपोर्ट करता है और समाप्ति तिथि अभी भी मान्य है, फिर छूट बनाता है। छूट दिखाती है कि इसका अनुरोध किसने किया। यदि Grip अब निष्कर्ष की रिपोर्ट नहीं करता, तो अनुरोध इसके बजाय बंद कर दिया जाता है।</li>
    </ol>
    <p>उपयोगकर्ता अपने अनुरोधों का परिणाम, और दिया गया कोई भी कारण, पोस्चर प्रबंधन पेज पर <strong>आपके छूट अनुरोध</strong> के अंतर्गत देखते हैं।</p>

    <h3>ईमेल सूचनाएं</h3>
    <p>जब ईमेल सक्षम होता है, तो प्रत्येक नया अनुरोध हर उस अनुमोदक को ईमेल किया जाता है जो सभी टेनेंट देख सकता है, और प्रत्येक निर्णय अनुरोध करने वाले व्यक्ति को वापस ईमेल किया जाता है। अनुरोध वापस लेने पर कुछ नहीं भेजा जाता। ईमेल जांच और टेनेंट का नाम बताते हैं और जांच से लिंक करते हैं, लेकिन कभी भी निष्कर्ष का नाम नहीं बताते, क्योंकि निष्कर्ष लोगों की पहचान कर सकते हैं। शब्दावली <span class="menu-label">Admin</span> &rarr; <span class="menu-label">ईमेल सेटिंग्स</span> &rarr; <strong>Shadow SaaS</strong> के अंतर्गत संपादित की जाती है (टेम्पलेट <em>Posture Waiver Requested</em> और <em>Posture Waiver Decided</em>)।</p>
    <p>इन ईमेल को रोकने के लिए, उसी टैब पर <span class="field-label">पोस्चर छूट ईमेल भेजें</span> से चेक हटाएं। अनुरोध और अनुमोदन काम करते रहते हैं; केवल ईमेल बंद होते हैं।</p>
    <p>नए अनुरोधों को किसी विशेष पते पर भेजने के लिए, जैसे साझा मेलबॉक्स, उन्हें उसी टैब पर <span class="field-label">छूट अनुरोध प्राप्तकर्ता</span> में अल्पविराम से अलग करके दर्ज करें। यह खाली होने पर सभी टेनेंट देखने वाले प्रत्येक अनुमोदक को ईमेल भेजा जाता है। निर्णय ईमेल हमेशा अनुरोधकर्ता को जाते हैं।</p>

    <h3>ACL समूह प्रबंधन में अनुमतियाँ</h3>
    <p><span class="menu-label">Admin</span> &rarr; <span class="menu-label">ACL समूह प्रबंधन</span> तीन अनुमतियों के साथ एक <strong>पोस्चर प्रबंधन (Grip)</strong> अनुभाग दिखाता है:</p>
    <table class="doc-table">
        <tr><th>अनुमति</th><th>यह क्या अनुमति देती है</th></tr>
        <tr><td><code>posture.view</code></td><td>उपयोगकर्ता को प्रदान किए गए टेनेंट के लिए पोस्चर प्रबंधन और ITDR देखें</td></tr>
        <tr><td><code>posture.waiver_request</code></td><td>उन टेनेंट के निष्कर्षों के लिए छूट का अनुरोध करें</td></tr>
        <tr><td><code>posture.waiver_approve</code></td><td>छूट अनुरोधों को स्वीकृत या अस्वीकार करें</td></tr>
    </table>
    <p>Posture Management समूह के पास देखने और अनुरोध करने की अनुमति है; Administrator और Cyber TPRM के पास तीनों हैं; Auditor के पास देखने की अनुमति है। अंतर्निहित समूहों को बदला नहीं जा सकता, लेकिन आप एक कस्टम समूह बनाकर उसे ये अनुमतियाँ दे सकते हैं। <code>posture.view</code> वाले कस्टम समूह को भी समूह डायलॉग में टेनेंट सूची मिलती है।</p>

    <h3>डैशबोर्ड कार्ड</h3>
    <p>Grip कनेक्टेड होने पर, डैशबोर्ड एक <strong>पोस्चर प्रबंधन</strong> कार्ड दिखा सकता है जिसमें पोस्चर स्कोर, विफल जांचों की संख्या और कनेक्टेड टेनेंट की संख्या होती है। अनुमोदक यह भी देखते हैं कि कितने छूट अनुरोध प्रतीक्षा में हैं; अन्य उपयोगकर्ता देखते हैं कि कितनी उच्च-गंभीरता वाली जांचें विफल हो रही हैं। Posture Management उपयोगकर्ता केवल अपने टेनेंट के आंकड़े देखते हैं। <span class="menu-label">Profile</span> &rarr; <strong>डैशबोर्ड मॉड्यूल</strong> के अंतर्गत चुनें कि कौन से कार्ड दिखाई दें (अधिकतम 10)।</p>
</div>

<div class="doc-section" id="shadow-saas-hero">
    <h2>Hero Shadow SaaS Integration <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>HERO Security</strong> एक वैकल्पिक Shadow SaaS प्रदाता है। Grip के बजाय, आप एक HERO खाता कनेक्ट कर सकते हैं और प्लेटफ़ॉर्म HERO द्वारा खोजे गए विक्रेताओं को &mdash; उनकी स्थिति, एक जोखिम स्कोर, सबसे सक्रिय संपर्क और उपयोगकर्ता गणना के साथ &mdash; उसी <a href="#tprm-shadow-saas">Shadow SaaS</a> सूची में खींचता है। Grip और Hero <strong>परस्पर अनन्य</strong> हैं: Hero सक्षम करने से Grip स्वचालित रूप से अक्षम हो जाता है (और इसके विपरीत), इसलिए सूची हमेशा ठीक एक प्रदाता द्वारा फीड की जाती है।</p>
    <p>इसे एक प्रशासक द्वारा <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> पर <strong>Hero</strong> टैब पर कॉन्फ़िगर किया जाता है।</p>

    <h3>Hero कनेक्ट करना (चरण दर चरण)</h3>
    <ol class="steps">
        <li>HERO एडमिन पैनल में, एक <strong>API client</strong> बनाएं और उसकी <strong>Client ID</strong> और <strong>Client Secret</strong> कॉपी करें (secret केवल एक बार दिखाई देती है)।</li>
        <li>प्लेटफ़ॉर्म में, <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> पर जाएं और <strong>HERO Security Connection</strong> कार्ड खोजने के लिए <strong>Hero</strong> टैब खोलें।</li>
        <li><span class="field-label">Enable HERO Security integration</span> टिक करें (यह Grip को अक्षम करता है)।</li>
        <li>जब तक अन्यथा न कहा जाए <span class="field-label">Server (Base URL)</span> को <code>https://api.herosecurity.ai/stable</code> पर छोड़ दें, और अपनी <span class="field-label">Client ID</span> और <span class="field-label">Client Secret</span> पेस्ट करें।</li>
        <li><span class="btn-label">Save Configuration</span> पर क्लिक करें, फिर <span class="btn-label">Test Connection</span>। एक सफलता संदेश इस तरह दिखता है <em>"Connected to HERO — sample returned 1 record(s)"</em>।</li>
    </ol>

    <h3>बाद में आप क्या देखेंगे</h3>
    <p>HERO विक्रेता <span class="menu-label">Shadow SaaS</span> पृष्ठ पर Grip ऐप्स की तरह ही दिखाई देते हैं &mdash; <strong>Pending</strong> प्रविष्टियों के रूप में जिन्हें आप Allow, Deny या Dismiss कर सकते हैं। प्रत्येक विक्रेता के लिए प्लेटफ़ॉर्म रिकॉर्ड करता है:</p>
    <ul>
        <li><strong>Risk Score (1&ndash;5)</strong> &mdash; HERO के पास उस विक्रेता के लिए सबसे गंभीर खुली सुरक्षा समस्या से प्राप्त (critical&nbsp;=&nbsp;5 से low&nbsp;=&nbsp;2; बिना खुली समस्याओं वाले विक्रेताओं को बिना स्कोर के छोड़ा जाता है)। यह वही 1&ndash;5 पैमाना है जो Grip उपयोग करता है।</li>
        <li><strong>Relationship Manager</strong> &mdash; विक्रेता का सबसे सक्रिय देखा गया संपर्क (उच्चतम ईमेल गतिविधि वाला उपयोगकर्ता)।</li>
        <li><strong>Number of Users</strong> &mdash; कितने उपयोगकर्ताओं को विक्रेता के साथ इंटरैक्ट करते देखा गया।</li>
        <li><strong>Risk Type</strong> &mdash; HERO के engagement संकेतों (authorization, activity, commercial engagement) और खुली-समस्या गणना का सारांश।</li>
    </ul>
    <p>कुछ कॉलम जो अन्य स्रोत प्रदान करते हैं (एप्लिकेशन श्रेणी, MFA समर्थन, उल्लंघन इतिहास, ट्रैफ़िक वॉल्यूम, फ़ाइल-शेयरिंग) HERO API का हिस्सा नहीं हैं, इसलिए वे Hero पंक्तियों के लिए खाली रहते हैं।</p>

    <div class="callout callout-info">
        <strong>sync समय पर ध्यान दें।</strong> HERO प्रति विक्रेता अपना डेटा लौटाता है और अनुरोधों को rate-limit करता है, इसलिए एक बड़े tenant का पूर्ण ताज़ा पृष्ठभूमि में कई मिनट चलता है। शेड्यूल की गई जॉब और "Run Now" दोनों स्वचालित रूप से HERO की सीमाओं के भीतर रहने के लिए खुद को pace करते हैं।
    </div>
</div>

<div class="doc-section" id="zscaler">
    <h2>Zscaler Blocking Integration <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>Zscaler</strong> एक वेब-सुरक्षा सेवा है जो वेबसाइटों तक पहुंच को ब्लॉक कर सकती है। इस एकीकरण के साथ, जब आप Shadow SaaS पृष्ठ पर एक अनुचित ऐप को <strong>Deny</strong> करते हैं, तो प्लेटफ़ॉर्म स्वचालित रूप से उस ऐप के वेब डोमेन को आपके Zscaler खाते में एक ब्लॉकिंग सूची में जोड़ सकता है &mdash; ताकि लोग अब इसे नहीं पहुंच सकते। बाद में <strong>Allow</strong> क्लिक करने से ब्लॉक हट जाता है।</p>
    <p>इसे एक प्रशासक द्वारा <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Shadow SaaS</span> पर <strong>Zscaler Connection</strong> कार्ड पर कॉन्फ़िगर किया जाता है।</p>

    <h3>Zscaler कनेक्ट करना (चरण दर चरण)</h3>
    <ol class="steps">
        <li>Zscaler (ZIdentity) में, एक <strong>API Client</strong> बनाएं और उसकी <strong>Client ID</strong> और <strong>Client Secret</strong> कॉपी करें। अपना <strong>vanity domain</strong> नोट करें (<code>.zslogin.net</code> से पहले का हिस्सा)।</li>
        <li>ZIA में, एक <strong>custom URL Category</strong> बनाएं (या चुनें) जिसमें ब्लॉक किए गए डोमेन जोड़े जाएंगे, और उसका सटीक नाम नोट करें।</li>
        <li>प्लेटफ़ॉर्म के <strong>Zscaler Connection</strong> कार्ड में, <span class="field-label">Enable Zscaler URL-Category blocking on Deny</span> टिक करें।</li>
        <li><span class="field-label">API URL</span> (डिफ़ॉल्ट <code>https://api.zsapi.net</code>), <span class="field-label">ZIdentity Vanity Domain</span>, <span class="field-label">Client ID</span>, <span class="field-label">Client Secret</span>, और <span class="field-label">URL Category</span> नाम भरें।</li>
        <li><span class="btn-label">Save Configuration</span> पर क्लिक करें, फिर credentials काम करते हैं यह पुष्टि करने के लिए <span class="btn-label">Test Connection</span> पर क्लिक करें।</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/zscaler-card.png" alt="Zscaler Connection settings" loading="lazy">
        <figcaption><strong>Admin &rarr; Shadow SaaS &rarr; Zscaler Connection.</strong> सक्षम होने पर, Shadow SaaS ऐप पर <strong>Deny</strong> बटन उसके डोमेन को यहाँ आपके द्वारा नामित URL Category में जोड़ता है। Category Zscaler में पहले से मौजूद होनी चाहिए।</figcaption>
    </figure>
    <div class="callout callout-info">
        <strong>यदि ब्लॉकिंग बंद है,</strong> तो एक ऐप को deny करने से केवल प्लेटफ़ॉर्म में इसे अनुचित चिह्नित किया जाता है; Zscaler को कुछ नहीं भेजा जाता। आपको दिखाई देगा <em>"Marked unsanctioned. Zscaler integration is not enabled; domain not added to URL Category."</em>
    </div>
</div>


<div class="doc-section" id="breach-alerts">
    <h2>Breach / Cyber Alerts <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>Breach / Cyber Alerts</strong> पृष्ठ आपके विक्रेता आपूर्ति श्रृंखला के लिए उल्लंघन और threat-intelligence संकेतों को एक स्थान पर एकत्र करता है। इसे साइडबार में <span class="menu-label">Breach / Cyber Alerts</span> &rarr; <span class="menu-label">Breach Alerts</span> के अंतर्गत खोलें; एक लाल बैज नए अलर्ट की संख्या दिखाता है।</p>

    <h3>अलर्ट कहाँ से आते हैं</h3>
    <p>अलर्ट में AI Breach &amp; OSINT स्कैनर द्वारा सामने लाए गए उल्लंघन (देखें <a href="#admin-ai">AI Integration</a>) और, सक्षम होने पर, <a href="#shadow-saas-grip">Grip</a> से सुरक्षा घटनाएं शामिल हैं। प्रत्येक अलर्ट प्रभावित इकाई, संभावित रूप से प्रभावित उपयोगकर्ता, तकनीक, और इसका पता कब चला, दिखाता है। जिस SaaS ऐप को आपने एक विक्रेता के रूप में ऑनबोर्ड <strong>नहीं</strong> किया है, उस पर एक घटना को संभावित रूप से प्रभावित उपयोगकर्ताओं की संख्या के साथ <strong>&ldquo;Shadow SaaS&rdquo;</strong> टैग किया जाता है; यदि वह ऐप बाद में ऑनबोर्ड किया जाता है, तो भविष्य की घटनाएं इसके बजाय विक्रेता से संलग्न होती हैं।</p>

    <h3>कौन प्रभावित हुआ</h3>
    <p>Grip-स्रोत वाली घटना के लिए, प्रभावित-उपयोगकर्ता गणना उस ऐप के लिए एक <strong>affected-users</strong> सूची से लिंक करती है। सूची पेज की गई और फ़िल्टर करने योग्य है (उदाहरण के लिए प्रमाणीकरण विधि द्वारा), और किसी विशिष्ट व्यक्ति को खोजने के लिए एक <strong>Search by name or email</strong> बॉक्स है। चूंकि roster एन्क्रिप्ट किया हुआ संग्रहीत है, खोज एप्लिकेशन में डिक्रिप्ट किए गए डेटा पर चलती है, इसलिए यह sorting और paging की तरह ही काम करती है।</p>

    <h3>अलर्ट को बल्क में निपटाना</h3>
    <p>प्रशासकों और Cyber TPRM उपयोगकर्ताओं को सूची पर एक multi-select टूलबार मिलता है। आप जो अलर्ट चाहते हैं उन्हें टिक करें (या <strong>Check all</strong> का उपयोग करें) और उन सभी पर एक बार में एक क्रिया लागू करें:</p>
    <ul>
        <li><span class="btn-label">Acknowledge</span> &mdash; अलर्ट को देखे गए के रूप में चिह्नित करें।</li>
        <li><span class="btn-label">False Positive</span> &mdash; उन्हें एक वास्तविक समस्या नहीं के रूप में चिह्नित करें।</li>
        <li><span class="btn-label">Delete</span> &mdash; उन्हें हटाएं। <strong>केवल प्रशासक</strong>, और चलने से पहले पुष्टि की जाती है।</li>
    </ul>
</div>


<!-- ================================================================
     ADMIN PORTAL
     ================================================================ -->
<div class="doc-section" id="legal-ccpa">
    <h2>कानूनी: CCPA वेंडर <span class="new-badge">2.6.2 में नया</span></h2>
    <p>वैकल्पिक <strong>CCPA मॉड्यूल</strong> कानूनी टीम को उन विक्रेताओं को खोजने और उनका मूल्यांकन करने में मदद करता है जो कैलिफ़ोर्निया उपभोक्ता गोपनीयता अधिनियम (CCPA) के तहत कैलिफ़ोर्निया निवासियों की व्यक्तिगत जानकारी संभालते हैं। एडमिन इसे <span class="menu-label">Admin</span> &rarr; <span class="menu-label">सुविधाएं</span> में चालू करता है।</p>
    <ul>
        <li><strong>ऑनबोर्डिंग पर दायरा निर्धारण:</strong> विक्रेता ऑनबोर्डिंग अनुरोध में एक छोटा <span class="field-label">कैलिफ़ोर्निया गोपनीयता (CCPA)</span> अनुभाग जुड़ जाता है। जब उत्तरों से पता चलता है कि विक्रेता दायरे में है, तो विक्रेता को CCPA बैज मिलता है और <strong>Legal</strong> समूह के सभी सदस्यों को ईमेल भेजा जाता है।</li>
        <li><strong>CCPA वेंडर सूची:</strong> <span class="menu-label">कानूनी</span> &rarr; <span class="menu-label">CCPA वेंडर</span> उन विक्रेताओं को दिखाता है जो दायरे में हैं, दायरे में नहीं हैं, या जिनका अभी मूल्यांकन नहीं हुआ है, साथ में उनका जोखिम स्तर, संभावित भूमिका (सेवा प्रदाता, ठेकेदार या तृतीय पक्ष) और उनकी प्रश्नावली की स्थिति।</li>
        <li><strong>प्रश्नावली और कमियां:</strong> Legal, Cyber TPRM और एडमिन विक्रेता के मूल्यांकन टैब से <span class="field-label">CCPA वेंडर गोपनीयता मूल्यांकन</span> भेजते हैं। आवश्यकता को पूरा न करने वाला हर उत्तर उसके कानूनी संदर्भ और गंभीरता के साथ एक कमी के रूप में सूचीबद्ध होता है।</li>
        <li><strong>मैनुअल ओवरराइड:</strong> एडमिन और Cyber TPRM उपयोगकर्ता विक्रेता रिकॉर्ड पर CCPA फ्लैग सेट या हटा सकते हैं। यह परिवर्तन ऑडिट लॉग में दर्ज होता है।</li>
    </ul>
</div>

<div class="doc-section" id="legal-contracts">
    <h2>कानूनी: अनुबंध (CLM) <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>अनुबंध जीवनचक्र प्रबंधन</strong> हर अनुबंध, उसके हर संस्करण और उसके साथ हुई हर घटना को एक ही स्थान पर रखता है। एडमिन इसे <span class="menu-label">Admin</span> &rarr; <span class="menu-label">सुविधाएं</span> में चालू करता है; इसे <span class="menu-label">कानूनी</span> &rarr; <span class="menu-label">अनुबंध (CLM)</span> से खोलें। एडमिन, Cyber TPRM, Legal और Procurement अनुबंध देख सकते हैं।</p>

    <h3>स्थितियां और कौन संपादित कर सकता है</h3>
    <p>अनुबंध <strong>इनटेक, ड्राफ़्टिंग, कानूनी समीक्षा, बातचीत, अनुमोदन, हस्ताक्षर के लिए तैयार, निष्पादित</strong> (या <strong>समाप्त</strong> / <strong>रद्द किया गया</strong>) स्थितियों से गुज़रता है। खरीद टीम अनुरोध खोलती है और इनटेक तथा ड्राफ़्टिंग में उन्हें संपादित कर सकती है, फिर उन्हें कानूनी समीक्षा के लिए भेजती है। कानूनी समीक्षा से अनुमोदन तक, खरीद टीम अनुबंध को केवल देख सकती है, जब तक कि कोई कानूनी उपयोगकर्ता <span class="field-label">खरीद टीम की संपादन पहुंच</span> कार्ड में किसी नामित व्यक्ति को उस पर संपादन अधिकार न दे। <strong>हस्ताक्षर के लिए तैयार</strong> एक अंतिम संस्करण को लॉक कर देता है (उसमें कोई ट्रैक किए गए परिवर्तन या टिप्पणियां नहीं बचीं): जब तक कानूनी टीम अनुबंध को वापस नहीं ले जाती, कुछ भी नया अपलोड नहीं किया जा सकता।</p>

    <h3>संस्करण, तुलना और हर फ़ाइल की समीक्षा</h3>
    <ul>
        <li>अपनी ओर से या प्रतिपक्ष की ओर से Word (.docx) या PDF फ़ाइलें <strong>अपलोड</strong> करें। हर फ़ाइल बिल्कुल वैसी ही रखी जाती है जैसी अपलोड की गई थी, उसके SHA-256 फ़िंगरप्रिंट के साथ, और मैलवेयर के लिए स्कैन की जाती है।</li>
        <li>हर संस्करण की स्वचालित रूप से समीक्षा होती है: ट्रैक किए गए परिवर्तन, टिप्पणियां, छिपा हुआ टेक्स्ट, मैक्रो या बाहरी लिंक जैसी जोखिम भरी सामग्री, और जिस संस्करण पर वह आधारित है उसकी तुलना में <strong>ट्रैक चेंजेस के बिना किए गए परिवर्तन</strong>।</li>
        <li>किन्हीं भी दो संस्करणों की <strong>तुलना</strong> करें और असली ट्रैक किए गए परिवर्तनों वाली Word रेडलाइन या PDF प्रति डाउनलोड करें। Word का फ़ॉर्मेटिंग बना रहता है।</li>
        <li>किसी पुराने संस्करण को <strong>पुनर्स्थापित</strong> करें: वह एक नए संस्करण के रूप में फिर से जोड़ा जाता है, इसलिए कुछ भी खोता नहीं है।</li>
    </ul>

    <h3>प्रतिपक्ष के परिवर्तनों के साथ काम करना</h3>
    <ol class="steps">
        <li><span class="field-label">टिप्पणियां</span> कार्ड में <span class="btn-label">vN प्रतिपक्ष के लिए डाउनलोड करें</span> का उपयोग करें, या नीचे बताया गया सुरक्षित लिंक भेजें। आंतरिक टिप्पणियां शामिल नहीं की जातीं, और फ़ाइल में आपके भेजे गए संस्करण का एक छिपा हुआ संदर्भ होता है।</li>
        <li>जब उनकी प्रति वापस आए, तो उसे अपलोड करें और <span class="field-label">आधारित</span> को स्वचालित पर छोड़ दें। उसे आपके भेजे गए संस्करण से मिलाया जाता है, भले ही आपने तब से नए संस्करण बनाए हों।</li>
        <li><span class="field-label">स्वीकृत करें या आपत्ति करें</span> कार्ड में हर ट्रैक किए गए परिवर्तन को स्वीकार या अस्वीकार करें, ट्रैक चेंजेस के बिना किए गए उनके परिवर्तनों के लिए <span class="field-label">हमारी भाषा वापस रखें</span> पर टिक करें, या बाकी सभी को एक साथ स्वीकार या अस्वीकार करें। आपके निर्णय एक नए संस्करण के रूप में सहेजे जाते हैं; उनकी फ़ाइल वैसी ही रखी जाती है जैसी प्राप्त हुई थी।</li>
    </ol>

    <h3>टिप्पणियां और नोट्स</h3>
    <p>किसी संस्करण में Word टिप्पणियां <strong>आंतरिक</strong> या <strong>साझा</strong> के रूप में चिह्नित होती हैं। प्रतिपक्ष की प्रति में केवल साझा टिप्पणियां जाती हैं। आप दस्तावेज़ में टिप्पणी भी जोड़ सकते हैं, या एक आंतरिक नोट जो कभी किसी फ़ाइल में नहीं लिखा जाता।</p>

    <h3>AI समीक्षा और प्रश्न (वैकल्पिक)</h3>
    <p>जब कोई एडमिन <span class="menu-label">Admin</span> &rarr; <span class="menu-label">सुविधाएं</span> में <span class="field-label">अनुबंधों की AI समीक्षा</span> चालू करता है, तो कानूनी टीम किसी संस्करण को अनुबंध <span class="field-label">प्लेबुक</span> के विरुद्ध जांच सकती है, संस्करणों के बीच परिवर्तनों की व्याख्या पा सकती है, और &quot;क्या यह अनुबंध विक्रेता को हमारे डेटा पर AI का उपयोग करने की अनुमति देता है?&quot; जैसे प्रश्न पूछ सकती है। उत्तर अनुबंध को उद्धृत करते हैं, और सुझाई गई भाषा को ट्रैक किए गए परिवर्तनों के रूप में दस्तावेज़ पर लागू किया जा सकता है। अनुबंध का टेक्स्ट <span class="menu-label">Admin</span> &rarr; <span class="menu-label">AI एकीकरण</span> में कॉन्फ़िगर किए गए AI प्लेटफ़ॉर्म पर भेजा जाता है।</p>

    <h3>गतिविधि लॉग</h3>
    <p>हर अपलोड, डाउनलोड, स्थिति परिवर्तन, निर्णय और पोर्टल क्रिया एक छेड़छाड़-प्रकट लॉग में दर्ज होती है: हर प्रविष्टि अपनी पिछली प्रविष्टि से श्रृंखला में जुड़ी होती है, और पृष्ठ दिखाता है कि श्रृंखला अखंड है या नहीं।</p>
</div>

<div class="doc-section" id="legal-contract-portal">
    <h2>प्रतिपक्ष के साथ अनुबंध साझा करना (सुरक्षित लिंक) <span class="new-badge">2.6.2 में नया</span></h2>
    <p>फ़ाइलें बार-बार ईमेल करने के बजाय, कानूनी टीम प्रतिपक्ष की कानूनी टीम को एक <strong>सुरक्षित लिंक</strong> भेज सकती है। इसके माध्यम से वे आपका चुना हुआ संस्करण डाउनलोड कर सकते हैं, अपना उत्तर अपलोड कर सकते हैं, आपको संदेश भेज सकते हैं, या अपनी सहमति की पुष्टि कर सकते हैं।</p>
    <ol class="steps">
        <li>अनुबंध पर <span class="field-label">प्रतिपक्ष के साथ साझा करें</span> और <span class="field-label">सुरक्षित लिंक भेजें</span> खोलें।</li>
        <li>उनका ईमेल (और नाम) दर्ज करें, साझा करने के लिए संस्करण चुनें, लिंक कितने दिन काम करेगा (1 से 60, डिफ़ॉल्ट 14), क्या वे उत्तर अपलोड कर सकते हैं, और एक वैकल्पिक संदेश।</li>
        <li><span class="btn-label">लिंक बनाएं</span> पर क्लिक करें। लिंक उन्हें ईमेल किया जाता है और कॉपी करने के लिए आपको <strong>केवल एक बार</strong> दिखाया जाता है। FairTPRM उसका केवल एक फ़िंगरप्रिंट संग्रहीत करता है, इसलिए उसे फिर से नहीं दिखाया जा सकता।</li>
    </ol>
    <p><strong>प्रतिपक्ष क्या देखता है:</strong> हर बार जब वे लिंक को किसी नए ब्राउज़र में खोलते हैं, हम उन्हें 6-अंकों का कोड ईमेल करते हैं, इसलिए आगे भेजा गया लिंक किसी और के काम का नहीं होता। कोड दर्ज करने के बाद वे साझा संस्करण डाउनलोड कर सकते हैं (आंतरिक टिप्पणियों के बिना), Word या PDF फ़ाइलें अपलोड कर सकते हैं, संदेश भेज सकते हैं, और साझा किए गए संस्करण पर अपनी सहमति की पुष्टि के लिए एक बॉक्स पर टिक कर सकते हैं। उनके अपलोड प्रतिपक्ष की ओर से नए संस्करण बन जाते हैं, जिन्हें आपके साझा किए गए संस्करण से मिलाया जाता है और जिन पर सभी सामान्य जांचें लागू होती हैं।</p>
    <p><strong>आप क्या देखते हैं:</strong> कार्ड हर लिंक को उसकी स्थिति (सक्रिय, समाप्त, वापस लिया गया, बदला गया, लॉक) और उसे कितनी बार खोला गया, के साथ सूचीबद्ध करता है, और उनके संदेश तथा सहमतियां दिखाता है। जब भी वे अपलोड करते हैं, लिखते हैं या सहमति देते हैं, अनुबंध के कानूनी स्वामी (या, यदि कोई नहीं है, तो Legal समूह) को ईमेल भेजा जाता है।</p>
    <div class="callout callout-info">
        <strong>अंतर्निहित सुरक्षा:</strong> कोड 10 मिनट बाद समाप्त हो जाते हैं और एक घंटे में अधिकतम 5 भेजे जाते हैं; 20 गलत कोड लिंक को लॉक कर देते हैं। उसी व्यक्ति को नया लिंक भेजने पर पुराना लिंक बदल जाता है। आप किसी भी समय लिंक वापस ले सकते हैं। अनुबंध के हस्ताक्षर के लिए तैयार होते ही अपलोड बंद हो जाते हैं, और अनुबंध निष्पादित, समाप्त या रद्द होने पर हर लिंक काम करना बंद कर देता है।
    </div>
</div>

<div class="doc-section" id="legal-contract-signature">
    <h2>इलेक्ट्रॉनिक हस्ताक्षर <span class="new-badge">2.6.2 में नया</span></h2>
    <p>जब कोई अनुबंध <strong>हस्ताक्षर के लिए तैयार</strong> होता है, तो कानूनी टीम लॉक किया गया संस्करण हस्ताक्षर करने वाले हर व्यक्ति को भेज सकती है, चाहे वह हमारी ओर से हो या प्रतिपक्ष की ओर से। हस्ताक्षरकर्ताओं को खाते की आवश्यकता नहीं होती। जब अंतिम व्यक्ति हस्ताक्षर कर देता है, तो FairTPRM एक पूर्णता प्रमाणपत्र जोड़ता है, PDF को सील करता है और अनुबंध को <strong>निष्पादित</strong> स्थिति में ले जाता है।</p>
    <ol class="steps">
        <li>अनुबंध को <span class="field-label">हस्ताक्षर के लिए तैयार</span> में ले जाएं। इससे हस्ताक्षर किया जाने वाला संस्करण लॉक हो जाता है (उसमें कोई ट्रैक किए गए परिवर्तन, टिप्पणियां या छिपा हुआ टेक्स्ट नहीं होना चाहिए)।</li>
        <li><span class="field-label">हस्ताक्षर</span> कार्ड में हर हस्ताक्षरकर्ता जोड़ें: नाम, ईमेल, और वैकल्पिक रूप से पद, कंपनी और पक्ष (हमारा पक्ष या प्रतिपक्ष)। अधिकतम 10 हस्ताक्षरकर्ता।</li>
        <li>चुनें कि वे सूचीबद्ध क्रम में <strong>एक के बाद एक</strong> हस्ताक्षर करें या सभी एक साथ; अनुरोध कितने दिन खुला रहेगा (1 से 60, डिफ़ॉल्ट 30); और एक वैकल्पिक संदेश।</li>
        <li><span class="btn-label">हस्ताक्षर के लिए भेजें</span> पर क्लिक करें। जिस हस्ताक्षरकर्ता की बारी है, उसे उसके अपने लिंक के साथ एक ईमेल मिलता है। ईमेल न पहुंचने की स्थिति में कॉपी करने के लिए लिंक आपको भी <strong>केवल एक बार</strong> दिखाए जाते हैं।</li>
    </ol>
    <h3>हस्ताक्षरकर्ता क्या करता है</h3>
    <ol class="steps">
        <li><strong>पुष्टि करता है कि यह वही है:</strong> लिंक खोलने पर 6-अंकों का कोड मांगा जाता है, जो उसे ईमेल किया जाता है। उसके मेलबॉक्स तक पहुंच के बिना आगे भेजा गया लिंक किसी काम का नहीं होता।</li>
        <li><strong>इलेक्ट्रॉनिक रूप से हस्ताक्षर करने के लिए सहमति देता है:</strong> वह एक संक्षिप्त सहमति सूचना पढ़ता है (इलेक्ट्रॉनिक रिकॉर्ड और हस्ताक्षर, अनुरोध पर कागज़ी प्रति, सहमति कैसे वापस लें) और एक बॉक्स पर टिक करता है।</li>
        <li><strong>दस्तावेज़ खोलता है:</strong> हस्ताक्षर किया जाने वाला PDF एक नए टैब में खुलता है। उसे खोले बिना वह हस्ताक्षर नहीं कर सकता।</li>
        <li><strong>हस्ताक्षर करता है:</strong> वह अपना पूरा नाम (और वैकल्पिक रूप से अपना पद) टाइप करता है और एक बॉक्स पर टिक करके पुष्टि करता है कि वह इस दस्तावेज़ पर, जिसकी पहचान उसके फ़िंगरप्रिंट से होती है, हस्ताक्षर करने का इरादा रखता है। वह कारण बताकर हस्ताक्षर करने से <strong>इनकार</strong> भी कर सकता है।</li>
    </ol>
    <p>सभी एक ही PDF पर हस्ताक्षर करते हैं। अनुरोध भेजे जाने पर उसका SHA-256 फ़िंगरप्रिंट दर्ज किया जाता है और हर हस्ताक्षरकर्ता उसकी पुष्टि करता है, इसलिए कोई भी किसी दूसरी फ़ाइल पर हस्ताक्षर नहीं कर सकता।</p>
    <h3>निष्पादित प्रति</h3>
    <p>अंतिम हस्ताक्षर के बाद, FairTPRM एक <strong>पूर्णता प्रमाणपत्र</strong> जोड़ता है, जिसमें हर हस्ताक्षरकर्ता, उसका ईमेल, उसने कब पुष्टि की, सहमति दी, दस्तावेज़ खोला और हस्ताक्षर किए, उसके द्वारा टाइप किया गया नाम, उसका IP पता और ब्राउज़र, तथा दस्तावेज़ का फ़िंगरप्रिंट सूचीबद्ध होता है। इसके बाद PDF को एक डिजिटल हस्ताक्षर से सील किया जाता है: बाद में किया गया कोई भी परिवर्तन Adobe Acrobat या किसी अन्य PDF रीडर के हस्ताक्षर पैनल में अमान्य के रूप में दिखता है। हस्ताक्षरकर्ताओं और कानूनी टीम को निष्पादित प्रति का लिंक ईमेल किया जाता है, और कानूनी टीम हस्ताक्षर कार्ड से निष्पादित प्रति और भेजा गया PDF डाउनलोड कर सकती है।</p>
    <p><strong>वैकल्पिक विश्वसनीय टाइमस्टैम्प:</strong> एडमिन <span class="menu-label">Admin</span> &rarr; <span class="menu-label">सुविधाएं</span> &rarr; <span class="field-label">अनुबंध जीवनचक्र प्रबंधन (CLM)</span> में एक टाइमस्टैम्प सर्वर (RFC 3161) सेट कर सकता है। तब हर निष्पादित प्रति में उस सर्वर का एक टाइमस्टैम्प भी होता है, जो इस सिस्टम से स्वतंत्र रूप से सिद्ध करता है कि उस पर कब हस्ताक्षर किए गए। यदि सर्वर तक नहीं पहुंचा जा सकता, तो हस्ताक्षर मान्य रहते हैं और कानूनी टीम हस्ताक्षर कार्ड से सील करने का फिर से प्रयास कर सकती है।</p>
    <h3>ट्रैकिंग और परिवर्तन</h3>
    <p>हस्ताक्षर कार्ड हर हस्ताक्षरकर्ता का चरण दिखाता है (आमंत्रित, लिंक खोला, पुष्टि की, सहमति दी, दस्तावेज़ खोला, हस्ताक्षर किए, अस्वीकार किया, लॉक)। जब कोई हस्ताक्षर करता है, इनकार करता है या उसका लिंक लॉक हो जाता है, तो कानूनी टीम को ईमेल भेजा जाता है। कानूनी टीम किसी हस्ताक्षरकर्ता को नया लिंक भेज सकती है (पुराना लिंक काम करना बंद कर देता है और लॉक लिंक अनलॉक हो जाता है) या कारण बताकर पूरा अनुरोध वापस ले सकती है। अनुबंध को हस्ताक्षर के लिए तैयार स्थिति से बाहर ले जाने पर खुला अनुरोध स्वचालित रूप से वापस ले लिया जाता है। अस्वीकृत, वापस लिए गए या समाप्त अनुरोध के स्थान पर नया अनुरोध भेजा जा सकता है।</p>
    <div class="callout callout-info">
        <strong>अंतर्निहित सुरक्षा:</strong> केवल Legal ही भेज, फिर से भेज या वापस ले सकता है। लिंक केवल फ़िंगरप्रिंट के रूप में संग्रहीत किए जाते हैं। कोड 10 मिनट बाद समाप्त हो जाते हैं और एक घंटे में अधिकतम 5 भेजे जाते हैं; 20 गलत कोड लिंक को लॉक कर देते हैं। हर चरण (भेजा गया, कोड मांगा गया, पुष्टि की गई, सहमति, दस्तावेज़ खोला गया, हस्ताक्षर किए गए, अस्वीकार किया गया, वापस लिया गया, पूर्ण हुआ, डाउनलोड किया गया) अनुबंध के छेड़छाड़-प्रकट गतिविधि लॉग में दर्ज किया जाता है।
    </div>
    <div class="callout callout-warning">
        <strong>कानूनी मान्यता के बारे में:</strong> यह एक साधारण इलेक्ट्रॉनिक हस्ताक्षर है, जैसा कि अमेरिका के ESIGN Act और UETA तथा EU में eIDAS द्वारा मान्यता प्राप्त है। कुछ दस्तावेज़ों (उदाहरण के लिए कुछ अचल संपत्ति, पारिवारिक या नोटरीकृत दस्तावेज़, या ऐसे अनुबंध जिनके लिए योग्य इलेक्ट्रॉनिक हस्ताक्षर आवश्यक है) पर इस तरह हस्ताक्षर नहीं किए जा सकते। संदेह होने पर अपने कानूनी सलाहकार से परामर्श करें।
    </div>
</div>

<div class="doc-section" id="legal-clm-access">
    <h2>अनुबंध पहुंच नीति <span class="new-badge">3.1.0 में नया</span></h2>
    <p>एक ही नीति तय करती है कि अनुबंधों को कौन पढ़ सकता है, उनकी समीक्षा कर सकता है और उन्हें प्रबंधित कर सकता है। हर पृष्ठ, सूची, फ़ाइल डाउनलोड, डैशबोर्ड का आंकड़ा, ईमेल और API कॉल इसी नीति से पूछता है, इसलिए किसी व्यक्ति को एक जगह वह कभी नहीं दिखता जो उसे दूसरी जगह मना किया गया है। इसे <span class="menu-label">कानूनी</span> &rarr; <span class="menu-label">CLM सेटिंग्स</span> &rarr; <span class="field-label">पहुंच नीति</span> में सेट करें।</p>
    <table class="doc-table">
        <tr><th>सेटिंग</th><th>कौन क्या कर सकता है</th></tr>
        <tr><td><strong>Small team</strong> (डिफ़ॉल्ट)</td><td>एडमिन और Legal अनुबंधों को प्रबंधित करते हैं। Cyber TPRM पढ़ती है और टिप्पणी करती है। Procurement इनटेक और ड्राफ़्टिंग पर काम करती है और बाकी पढ़ती है।</td></tr>
        <tr><td><strong>Enterprise</strong></td><td>ज़िम्मेदारियां अलग-अलग हैं। केवल Legal अनुबंधों को प्रबंधित करता है। Cyber TPRM पढ़ता है और टिप्पणी करता है। Procurement इनटेक और ड्राफ़्टिंग पर काम करता है। ऑडिटर पढ़ते हैं। एडमिन खाते को केवल एडमिन होने के नाते अनुबंधों तक कोई पहुंच नहीं मिलती। किसी संस्करण को हस्ताक्षर के लिए तभी लॉक किया जा सकता है जब एक अनुमोदन पैकेज अनुमोदित हो चुका हो।</td></tr>
    </table>
    <p>आपके सेटिंग बदलने से पहले, पृष्ठ दिखाता है कि इस बदलाव का हर व्यक्ति के लिए क्या अर्थ है। नीति को <strong>कड़ा करना</strong> तुरंत लागू होता है। उसे <strong>ढीला करना</strong> केवल प्रस्तावित होता है: यह तब प्रभावी होता है जब Legal समूह का दूसरा व्यक्ति इसकी पुष्टि करता है। हर बार जब कोई संस्करण हस्ताक्षर के लिए लॉक किया जाता है, तब लागू नीति का संशोधन गतिविधि लॉग में लिखा जाता है।</p>
    <h3>प्रतिबंधित अनुबंध</h3>
    <p>किसी अनुबंध को, कारण के साथ, उसके कानूनी स्वामी और नामित लोगों की पहुंच सूची तक प्रतिबंधित किया जा सकता है। बाकी सभी के लिए अनुबंध हर जगह से छोड़ दिया जाता है: सूचियां, गिनतियां, नवीनीकरण दृश्य, लिंक किए गए समझौते, डैशबोर्ड, नाम के सुझाव, नवीनीकरण और बीमा के ईमेल, फ़ाइल डाउनलोड और API (कोई API टोकन कभी प्रतिबंधित अनुबंध तक नहीं पहुंचता)। उसका पता खोलने पर एक सूचना दिखती है जो किसी चीज़ का नाम नहीं बताती।</p>
    <ul>
        <li>अनुमोदक, प्रतिनिधि और वह व्यक्ति जिसे सूचना पत्र सौंपा गया है, पहुंच सूची में अपने आप जुड़ जाते हैं।</li>
        <li>अनुबंध को प्रबंधित करने वाले अंतिम व्यक्ति को सूची से हटाया नहीं जा सकता।</li>
        <li>बिना अनुबंध भूमिका वाले व्यक्ति को केवल एक अनुबंध पढ़ने के लिए जोड़ा जा सकता है।</li>
    </ul>
    <h3>असाधारण पहुंच</h3>
    <p>केवल सुपर एडमिन ही ऐसा अनुबंध खोल सकता है जिसे देखने की उसे अनुमति नहीं है, और वह भी केवल लिखित कारण देकर। जब कोई एडमिन किसी अन्य उपयोगकर्ता के रूप में कार्य कर रहा हो, तब यह काम नहीं करता। यह पहुँच:</p>
    <p><strong>प्रतिबंधित अनुबंध.</strong> ये अनुबंध केवल अपनी एक्सेस सूची के लोगों के लिए हैं। आप देख सकते हैं कि वे मौजूद हैं और कब तक चलते हैं, पर उनका नाम या फ़ाइल नहीं। किसी को पढ़ने के लिए अस्थायी एक्सेस मांगें।</p>
    <ul>
        <li>तय घंटों के बाद अपने आप समाप्त हो जाती है (डिफ़ॉल्ट 4; 1 से 24, पहुंच नीति कार्ड पर सेट होती है);</li>
        <li>अनुबंध के गतिविधि लॉग और ऑडिट लॉग में लिखी जाती है;</li>
        <li>ईमेल से कानूनी स्वामी और पहुंच सूची को बताई जाती है;</li>
        <li>तब तक समीक्षा सूची में रहती है जब तक कोई दूसरा व्यक्ति उसकी समीक्षा नहीं कर लेता;</li>
        <li>उस व्यक्ति को केवल पढ़ने के अधिकार देती है जिसकी भूमिका अनुबंधों को प्रबंधित नहीं करती।</li>
    </ul>
    <div class="callout callout-info">
        <strong>जानने योग्य:</strong> डैशबोर्ड अपने कैश किए गए आंकड़े हर दर्शक वर्ग के लिए अलग रखता है, इसलिए कोई गिनती कभी यह प्रकट नहीं करती कि कोई प्रतिबंधित अनुबंध मौजूद है।
    </div>
</div>

<div class="doc-section" id="legal-clm-account-changes">
    <h2>खाता बदलने पर अनुबंध की ज़िम्मेदारियां <span class="new-badge">3.1.0 में नया</span></h2>
    <p>जब कोई खाता निष्क्रिय किया जाता है या हटाया जाता है (SCIM के माध्यम से, किसी एडमिन द्वारा, या किसी शेड्यूल की गई कार्रवाई द्वारा), या वह भूमिका खो देता है जो किसी ज़िम्मेदारी के लिए आवश्यक है, तो FairTPRM उस व्यक्ति की अनुबंध ज़िम्मेदारियों को संभालता है। एक दैनिक जांच कहीं और किए गए बदलावों को पकड़ती है। <strong>कुछ भी अपने आप दोबारा नहीं सौंपा जाता:</strong> कानूनी टीम का एक व्यक्ति तय करता है कि ज़िम्मेदारी कौन संभालेगा।</p>
    <table class="doc-table">
        <tr><th>वह व्यक्ति था</th><th>क्या होता है</th></tr>
        <tr><td>लंबित अनुमोदन वाला अनुमोदक</td><td>अनुमोदन मुक्त कर दिया जाता है। अनुमोदन पैकेज खुला रहता है और अनुबंध को हस्ताक्षर के लिए तब तक लॉक नहीं किया जा सकता जब तक कानूनी टीम कोई प्रतिस्थापन नामित न करे या पैकेज वापस न ले। पहले लिए जा चुके निर्णय रिकॉर्ड में बने रहते हैं, और प्रतिस्थापन उन्हें देखता है।</td></tr>
        <tr><td>किसी खुले अनुबंध का कानूनी स्वामी या खरीद मालिक</td><td>अनुबंध, अनुबंध सूची की एक कतार में चला जाता है। कानूनी टीम अनुबंध पृष्ठ पर उत्तराधिकारी नामित करती है।</td></tr>
        <tr><td>ऐसा हस्ताक्षरकर्ता जिसका इन-ऐप हस्ताक्षर अभी बाकी है</td><td>हस्ताक्षर उसी कतार में चला जाता है। सिस्टम कभी किसी हस्ताक्षरकर्ता को नहीं बदलता।</td></tr>
        <tr><td>संपादन अधिकार, पहुंच सूची की प्रविष्टि, सूचना पत्र, या प्रस्तावित नीति परिवर्तन रखने वाला</td><td>ये वापस ले लिए जाते हैं।</td></tr>
    </table>
    <p>पहचान प्रदाता अक्सर एक ही बदलाव की सूचना एक से अधिक बार देता है: दोहराई गई सूचना कोई दूसरा कार्य नहीं बनाती। खाते को फिर से सक्रिय करने से कुछ भी बहाल नहीं होता; ज़िम्मेदारियां किसी व्यक्ति द्वारा फिर से सौंपी जाती हैं। हर चरण अनुबंध के गतिविधि लॉग और ऑडिट लॉग में लिखा जाता है, और अनुबंधों को प्रबंधित करने वाले लोगों को हर बदलाव पर एक ईमेल मिलता है।</p>
</div>

<div class="doc-section" id="legal-clm-approval-rules">
    <h2>अनुमोदन नियम और चरण <span class="new-badge">3.1.0 में नया</span></h2>
    <p>अनुमोदन नियम बताते हैं कि किसी अनुबंध पर हस्ताक्षर किए जा सकने से पहले उसे किसे अनुमोदित करना होगा। इन्हें अनुबंधों को प्रबंधित करने वाले लोग <span class="menu-label">कानूनी</span> &rarr; <span class="menu-label">CLM सेटिंग्स</span> &rarr; <span class="field-label">अनुमोदन नियम</span> में रखते हैं। नियम न होने पर कुछ नहीं बदलता।</p>
    <p>एक नियम इस तरह पढ़ा जाता है: <em>किसी प्रकार</em> (या किसी भी प्रकार) के और <em>कम से कम किसी राशि</em> (या किसी भी राशि) के मूल्य वाले अनुबंधों को 1 से 5 तक के <em>किसी चरण</em> पर <em>एक नामित व्यक्ति</em> का, या <em>किसी समूह के किसी भी एक सदस्य</em> का अनुमोदन चाहिए।</p>
    <ol class="steps">
        <li>अनुमोदन नियम कार्ड पर अनुबंध का प्रकार, राशि और उसकी मुद्रा, अनुमोदक (कोई व्यक्ति या समूह) और चरण चुनें, और नियम जोड़ें।</li>
        <li>जब कोई किसी संस्करण के अनुमोदन का अनुरोध करता है, तो फ़ॉर्म लागू होने वाले नियमों की और हर नियम के लिए कौन उत्तर दे सकता है, इसकी सूची दिखाता है। हर नियम के लिए एक अनुमोदक नामित होना चाहिए।</li>
        <li>चरण क्रम से चलते हैं। एक ही चरण के अनुमोदकों से एक साथ पूछा जाता है। बाद के चरण से तभी पूछा जाता है, और वह तभी निर्णय ले सकता है, जब पहले वाला चरण पूरा हो जाए।</li>
        <li>जब हर चरण अनुमोदन कर देता है, तब संस्करण को हस्ताक्षर के लिए लॉक किया जा सकता है।</li>
    </ol>
    <h3>नियम क्या सुनिश्चित करते हैं</h3>
    <ul>
        <li><strong>किसी नियम को छोड़ा नहीं जा सकता।</strong> हर नियम के लिए अनुमोदक के बिना अनुरोध अस्वीकार कर दिया जाता है, अनुरोधकर्ता किसी नियम के लिए उत्तर नहीं दे सकता, और पैकेज वापस लेने से वह नहीं हटता जो नियम मांगता है।</li>
        <li><strong>अज्ञात मूल्य राशि से अधिक माना जाता है।</strong> बिना मूल्य वाला अनुबंध, या नियम की मुद्रा से भिन्न मुद्रा में मूल्य वाला अनुबंध, अनुमोदन की आवश्यकता वाला माना जाता है।</li>
        <li><strong>अनुमोदन शर्तों से बंधा है।</strong> यह ठीक उसी संस्करण और अनुबंध के प्रकार, मूल्य और मुद्रा को कवर करता है। इनमें से कोई एक बदलने पर पैकेज मान्य नहीं रहता और अनुमोदन फिर से मांगा जाता है।</li>
        <li><strong>दो बार जांच।</strong> नियमों की जांच तब होती है जब संस्करण हस्ताक्षर के लिए लॉक किया जाता है और फिर तब जब उसे हस्ताक्षर के लिए भेजा जाता है (अंतर्निहित ई-हस्ताक्षर या DocuSign), उस समय के अनुबंध और नियमों के अनुसार।</li>
        <li><strong>प्रतिस्थापन अपनी जगह बनाए रखते हैं।</strong> छोड़कर गए अनुमोदक का प्रतिस्थापन वही चरण और वही नियम संभालता है।</li>
    </ul>
    <p>नियम जोड़ना, बंद करना और हटाना ऑडिट लॉग में लिखा जाता है।</p>
</div>

<div class="doc-section" id="legal-clm-execution-evidence">
    <h2>निष्पादन साक्ष्य और सुधार <span class="new-badge">3.1.0 में नया</span></h2>
    <p>अनुबंध पर <span class="field-label">निष्पादन साक्ष्य</span> कार्ड दिखाता है कि अनुबंध पर हस्ताक्षर कैसे किए गए और यह कितनी अच्छी तरह प्रमाणित है: अंतर्निहित ई-हस्ताक्षर द्वारा सील किया गया, ऐसी हस्ताक्षरित प्रति जिसके हस्ताक्षर की पुष्टि हुई, लिखित कारण के साथ स्वीकार की गई प्रति, या रिकॉर्ड में कोई प्रति नहीं। कानूनी टीम बाद में रिकॉर्ड को ठीक कर सकती है। संग्रहीत फ़ाइल कभी नहीं बदली जाती, और हर कार्रवाई पुराने और नए मानों के साथ गतिविधि लॉग और ऑडिट लॉग में लिखी जाती है।</p>
    <h3>हस्ताक्षरित प्रति बाद में दर्ज करें</h3>
    <p>ऐसा निष्पादित या समाप्त अनुबंध जिसकी कोई हस्ताक्षरित प्रति रिकॉर्ड में नहीं है (साक्ष्य रखे जाने से पहले निष्पादित, या कारण के साथ निष्पादित के रूप में चिह्नित), PDF के मिल जाने पर उसे ले सकता है। फ़ाइल की वही हस्ताक्षर जांच होती है जो कहीं और हस्ताक्षरित किसी भी प्रति की होती है, वह लागू साक्ष्य बन जाती है और विक्रेता के साथ फ़ाइल की जाती है। अनुबंध की स्थिति और तारीखें नहीं बदलतीं।</p>
    <h3>विवरण सुधारें</h3>
    <p>कहीं और हस्ताक्षरित प्रति के साथ दर्ज की गई हस्ताक्षर की तारीख, हस्ताक्षरकर्ता और संदर्भ को कारण के साथ सुधारा जा सकता है।</p>
    <h3>गलत रिकॉर्ड का विखंडन करें</h3>
    <p>जब रिकॉर्ड ही गलत हो (गलत फ़ाइल, गलत अनुबंध, बिना अधिकार का हस्ताक्षर):</p>
    <ol class="steps">
        <li>एक कानूनी उपयोगकर्ता विखंडन का अनुरोध करता है और कारण देता है।</li>
        <li><strong>दूसरा</strong> कानूनी उपयोगकर्ता इसकी पुष्टि करता है। अनुरोध करने वाला व्यक्ति अपने ही अनुरोध की पुष्टि नहीं कर सकता; अनुरोध को छोड़ा भी जा सकता है।</li>
        <li>निष्पादित अनुबंध अनलॉक होकर <strong>बातचीत</strong> में वापस चला जाता है। समाप्त या रद्द किया गया अनुबंध अपनी स्थिति बनाए रखता है।</li>
    </ol>
    <p>फ़ाइल रिकॉर्ड में बनी रहती है, इस रूप में चिह्नित कि वह अब निष्पादित प्रति नहीं है, और कार्ड यह दिखाता रहता है कि किसने उसका विखंडन किया और क्यों। बाद में एक सही प्रति दर्ज की जा सकती है।</p>
    <div class="callout callout-info">
        <strong>हस्ताक्षर जांच के बारे में:</strong> हस्ताक्षरित PDF में अक्षुण्ण डिजिटल हस्ताक्षर की और हस्ताक्षर के बाद किए गए बदलावों की जांच की जाती है। वह सत्यापन डेटा जो कोई हस्ताक्षर सेवा अपने हस्ताक्षर के बाद जोड़ती है (प्रमाणपत्र और निरस्तीकरण उत्तर, जैसा DocuSign PDF में होता है) बदलाव नहीं है। ऐसा हस्ताक्षर जो अक्षुण्ण है लेकिन ऐसे प्रमाणपत्र प्राधिकरण द्वारा जारी किया गया है जिसे यह सर्वर नहीं जानता, मान्य लेकिन अविश्वसनीय के रूप में दिखाया जाता है।
    </div>
</div>

<div class="doc-section" id="legal-clm-docusign">
    <h2>DocuSign कनेक्टर <span class="new-badge">3.1.0 में नया</span></h2>
    <p>हस्ताक्षर के लिए लॉक किया गया संस्करण अंतर्निहित ई-हस्ताक्षर के बजाय आपके अपने DocuSign खाते के माध्यम से भेजा जा सकता है। भेजने में वही जांचें, वही लॉक किया गया संस्करण और ठीक वही PDF उपयोग होता है। हस्ताक्षरकर्ताओं को DocuSign का अपना ईमेल मिलता है और वे वहीं हस्ताक्षर करते हैं। जब लिफ़ाफ़ा पूरा हो जाता है, तो FairTPRM संयुक्त PDF (दस्तावेज़ और पूर्णता प्रमाणपत्र) डाउनलोड करता है, उसे बाइट-दर-बाइट वैसा ही रखता है, किसी भी हस्ताक्षरित प्रति की तरह उसकी जांच करता है, उसे विक्रेता के साथ फ़ाइल करता है और अनुबंध को <strong>निष्पादित</strong> स्थिति में ले जाता है।</p>
    <h3>अपना DocuSign खाता कनेक्ट करना</h3>
    <p>एडमिन यह एक बार करता है, <span class="menu-label">कानूनी</span> &rarr; <span class="menu-label">CLM सेटिंग्स</span> &rarr; <span class="field-label">DocuSign</span> में। आपको API पहुंच वाला DocuSign खाता चाहिए; परीक्षण के लिए निःशुल्क डेवलपर खाता पर्याप्त है।</p>
    <ol class="steps">
        <li><strong>एक ऐप बनाएं।</strong> DocuSign में <span class="menu-label">Apps and Keys</span> खोलें और एक ऐप जोड़ें। यदि DocuSign इंटीग्रेशन का प्रकार पूछता है, तो वह चुनें जो आपके अपने संगठन द्वारा उपयोग किए जाने वाले इंटीग्रेशन के लिए है (<em>Private custom integration</em> के रूप में दिखता है), पार्टनर या रीसेलर प्रकार नहीं। ऐप की <strong>इंटीग्रेशन कुंजी</strong> कॉपी करें।</li>
        <li><strong>एक कुंजी युग्म जोड़ें।</strong> ऐप में, Service Integration के अंतर्गत, एक RSA कुंजी युग्म जनरेट करें और <strong>निजी कुंजी</strong> तुरंत कॉपी करें: DocuSign इसे केवल एक बार दिखाता है। किसी गुप्त कुंजी की आवश्यकता नहीं है।</li>
        <li><strong>एक रीडायरेक्ट URI जोड़ें।</strong> ऐप में, अपने CLM सेटिंग्स पृष्ठ का पता (DocuSign कार्ड पर दिखाया गया) रीडायरेक्ट URI के रूप में जोड़ें। इसका उपयोग केवल नीचे दिए गए सहमति चरण के लिए होता है।</li>
        <li><strong>उपयोगकर्ता ID खोजें।</strong> Apps and Keys पृष्ठ पर, उस DocuSign उपयोगकर्ता का <strong>User ID</strong> कॉपी करें जिसके नाम से अनुबंध भेजे जाते हैं।</li>
        <li><strong>मान दर्ज करें।</strong> DocuSign कार्ड पर परिवेश (डेवलपर या प्रोडक्शन) चुनें, इंटीग्रेशन कुंजी, उपयोगकर्ता ID और निजी कुंजी दर्ज करें, और सहेजें। कनेक्शन की तुरंत जांच होती है।</li>
        <li><strong>एक बार सहमति दें।</strong> पहली जांच उत्तर देती है कि सहमति आवश्यक है। <span class="btn-label">DocuSign सहमति पृष्ठ खोलें</span> पर क्लिक करें, उस DocuSign उपयोगकर्ता के रूप में (या DocuSign एडमिन के रूप में) साइन इन करें और स्वीकार करें। आप CLM सेटिंग्स पर वापस आते हैं, जो कनेक्शन की फिर से जांच करता है और परिणाम दिखाता है।</li>
    </ol>
    <p>निजी कुंजी, Connect कुंजी और एक्सेस टोकन एन्क्रिप्ट करके संग्रहीत किए जाते हैं और फिर कभी नहीं दिखाए जाते। सर्वर को HTTPS पर <code>account.docusign.com</code> (प्रोडक्शन) या <code>account-d.docusign.com</code> (डेवलपर) और <code>*.docusign.net</code> तक पहुंच पाना चाहिए।</p>
    <h3>वैकल्पिक: DocuSign से स्थिति संदेश (Connect)</h3>
    <p>इसके बिना, एक शेड्यूल किया गया जॉब (<span class="field-label">CLM DocuSign Status</span>, हर 15 मिनट) हर खुले लिफ़ाफ़े को पढ़ता है। इसके साथ, DocuSign कुछ ही सेकंड में FairTPRM को हस्ताक्षर के बारे में बता देता है। आपका FairTPRM पता HTTPS पर इंटरनेट से पहुंच योग्य होना चाहिए।</p>
    <ol class="steps">
        <li>DocuSign में एडमिन पृष्ठ खोलें, फिर <span class="menu-label">Integrations</span> &rarr; <span class="menu-label">Connect</span> &rarr; <span class="menu-label">Connect Keys</span>, और एक गुप्त कुंजी जोड़ें। इसे तुरंत कॉपी करें।</li>
        <li>DocuSign कार्ड पर, इसे <span class="field-label">Connect HMAC कुंजी</span> के रूप में दर्ज करें और <span class="field-label">DocuSign से स्थिति संदेश प्राप्त करें (Connect)</span> पर टिक करें।</li>
    </ol>
    <p>DocuSign में किसी Connect कॉन्फ़िगरेशन की आवश्यकता नहीं है: हर लिफ़ाफ़ा वह पता साथ रखता है जिसे सूचित करना है। कोई संदेश तभी स्वीकार किया जाता है जब उसका HMAC-SHA256 हस्ताक्षर संग्रहीत कुंजी से मेल खाता है, दोहराया गया संदेश एक ही बार संभाला जाता है, और संदेश की किसी भी बात पर भरोसा नहीं किया जाता: वह केवल FairTPRM से उस लिफ़ाफ़े को DocuSign से पढ़वाता है।</p>
    <h3>लिफ़ाफ़ा भेजना और उस पर नज़र रखना</h3>
    <ol class="steps">
        <li>संस्करण को हस्ताक्षर के लिए लॉक करें और हस्ताक्षरकर्ता जोड़ें, जैसे अंतर्निहित ई-हस्ताक्षर के लिए।</li>
        <li><span class="field-label">इससे भेजें</span> के अंतर्गत <strong>DocuSign</strong> चुनें, फिर <span class="btn-label">हस्ताक्षर के लिए भेजें</span> पर क्लिक करें। हस्ताक्षर फ़ील्ड दस्तावेज़ के हस्ताक्षर स्थानों से आते हैं; जिस हस्ताक्षरकर्ता के लिए कोई स्थान नहीं है, उसे अंतिम पृष्ठ के निचले भाग में एक फ़ील्ड मिलता है। हस्ताक्षरकर्ता क्रम से या सभी एक साथ हस्ताक्षर करते हैं, और लिफ़ाफ़ा आपके चुने हुए दिनों के बाद समाप्त हो जाता है।</li>
        <li>हस्ताक्षर कार्ड लिफ़ाफ़े की स्थिति दिखाता है। कानूनी टीम मांग पर स्थिति पढ़ सकती है या कारण के साथ लिफ़ाफ़ा रद्द कर सकती है।</li>
    </ol>
    <ul>
        <li>कोई लिफ़ाफ़ा दो बार नहीं भेजा जाता: जब DocuSign का कोई उत्तर खो जाता है, तो कुछ भी दोबारा भेजने से पहले लिफ़ाफ़े को खोजा जाता है।</li>
        <li>अस्वीकृत, रद्द किए गए और समाप्त लिफ़ाफ़े कारण के साथ बंद होते हैं और अनुबंध को फिर से भेजे जाने के लिए तैयार छोड़ते हैं।</li>
        <li>जब तक कोई लिफ़ाफ़ा बाहर है, अनुबंध को अनलॉक नहीं किया जा सकता, दोबारा भेजा नहीं जा सकता और कहीं और हस्ताक्षरित के रूप में दर्ज नहीं किया जा सकता। पहले लिफ़ाफ़ा रद्द करें।</li>
    </ul>
    <div class="callout callout-warning">
        <strong>इस संस्करण की सीमाएं:</strong> प्रति लिफ़ाफ़ा एक PDF, कोई एम्बेडेड हस्ताक्षर नहीं, और कोई DocuSign टेम्पलेट नहीं। डेवलपर खाते से प्रोडक्शन में जाना DocuSign की ऐप की अपनी गो-लाइव समीक्षा के अनुसार होता है।
    </div>
    <p>DocuSign, Docusign, Inc. का ट्रेडमार्क है। FairTPRM, Docusign, Inc. से संबद्ध या उसके द्वारा समर्थित नहीं है।</p>
</div>

<div class="doc-section" id="dashboard-modules">
    <h2>डैशबोर्ड मॉड्यूल चयन <span class="new-badge">New in 2.6.2</span></h2>
    <p>प्रत्येक उपयोगकर्ता चुन सकता है कि उनके डैशबोर्ड पर कौन से टाइल दिखाई दें। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Profile</span> &rarr; <span class="menu-label">Dashboard Modules</span> (या आपका प्रोफ़ाइल पृष्ठ) पर जाएं और 10 तक मॉड्यूल चुनें।</p>
    <h3>उपलब्ध मॉड्यूल</h3>
    <ul>
        <li><strong>Risk Overview</strong> -- बैंड और प्रवृत्ति के अनुसार खुले जोखिम।</li>
        <li><strong>Vendor Summary</strong> -- टियर और स्थिति के अनुसार विक्रेता गिनती।</li>
        <li><strong>Assessment Status</strong> -- लंबित, प्रगति में और पूर्ण मूल्यांकन।</li>
        <li><strong>Compliance Score</strong> -- वर्तमान GRC परिपक्वता और अनुपालन प्रतिशत।</li>
        <li><strong>Shadow SaaS Activity</strong> -- हाल ही में खोजे गए या बदले गए अनुप्रयोग।</li>
        <li><strong>Posture Management</strong> -- Grip SSPM पोस्चर स्कोर और विफल जांच (केवल तब दिखाई जब Grip सक्षम हो)।</li>
        <li><strong>Upcoming Tasks</strong> -- जल्द देय एक्शन प्लान आइटम।</li>
        <li><strong>Recent Activity</strong> -- नवीनतम ऑडिट लॉग इवेंट।</li>
        <li><strong>FAIR Analysis Summary</strong> -- विक्रेताओं में वार्षिकीकृत हानि जोखिम।</li>
        <li><strong>Breach Alerts</strong> -- हालिया उल्लंघन और साइबर अलर्ट गिनती।</li>
    </ul>
    <p>क्रमबद्ध करने के लिए मॉड्यूल खींचें। परिवर्तन प्रति-उपयोगकर्ता हैं -- अन्य उपयोगकर्ताओं के डैशबोर्ड प्रभावित नहीं होते। लागू करने के लिए <span class="btn-label">Save</span> क्लिक करें।</p>
</div>

<div class="doc-section" id="admin-general">
    <h2>Admin Portal: सामान्य सेटिंग</h2>
    <p>Admin Portal साइडबार में <span class="menu-label">Administration</span> के माध्यम से (केवल एडमिन उपयोगकर्ता) या शीर्ष बार में <span class="btn-label">Admin</span> लिंक के माध्यम से सुलभ है।</p>
    <p>General Settings में शामिल हैं: एप्लिकेशन नाम, कंपनी नाम, सपोर्ट ईमेल और सिस्टम-व्यापी कॉन्फ़िगरेशन विकल्प।</p>
</div>

<div class="doc-section" id="admin-branding">
    <h2>Branding &amp; Theme</h2>
    <p>प्लेटफ़ॉर्म की उपस्थिति अनुकूलित करें: अपनी कंपनी का लोगो अपलोड करें, साइडबार रंग, हेडर रंग, बटन रंग और नेविगेशन चौड़ाई सेट करें। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Branding</span> पर जाएं।</p>
</div>

<div class="doc-section" id="admin-super-admin">
    <h2>सुपर-एडमिन खाता स्तर <span class="new-badge">New in 2.6.2</span></h2>
    <p>FairTPRM में एडमिन-स्तर के खातों के दो स्तर हैं: <strong>Super Administrators</strong> और मानक <strong>Administrators</strong>। केवल एक Super Administrator अन्य व्यवस्थापक खाते बना, संपादित, निष्क्रिय या हटा सकता है।</p>
    <h3>Super Admins की पहचान</h3>
    <p>उपयोगकर्ता Super Administrator है यदि निम्न में से कोई एक सत्य है:</p>
    <ul>
        <li>उनके खाते पर <span class="field-label">Super Admin</span> फ्लैग सेट है (किसी उपयोगकर्ता को संपादित करते समय <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> में दिखाई देता है)।</li>
        <li>वे अंतर्निहित <strong>Administrator</strong> समूह के सदस्य हैं।</li>
    </ul>
    <h3>यह क्यों महत्वपूर्ण है</h3>
    <p>मानक व्यवस्थापकों के पास पूर्ण प्लेटफ़ॉर्म पहुंच है लेकिन वे अन्य एडमिन खातों का प्रबंधन नहीं कर सकते। यह एस्केलेशन परिदृश्य को रोकता है जहां एक नियमित एडमिन अनधिकृत व्यवस्थापक खाते बना सकता था। यदि आपको किसी उपयोगकर्ता को एडमिन पहुंच देनी है, तो Super Admin के रूप में लॉग इन करें और या तो फ्लैग सेट करें या उपयोगकर्ता को Administrator समूह में जोड़ें।</p>
    <div class="callout callout-warning">
        <strong>पुनर्प्राप्ति:</strong> इंस्टॉलेशन के दौरान बनाया गया पहला एडमिन खाता Super Admin है। यदि आप सभी Super Admin खातों से लॉक हो जाते हैं, तो पहुंच पुनः प्राप्त करने के लिए <a href="#admin-saml">break-glass local login</a> का उपयोग करें।
    </div>
</div>

<div class="doc-section" id="admin-users">
    <h2>User Management</h2>
    <p>उपयोगकर्ता खाते और समूह असाइनमेंट प्रबंधित करें। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> पर जाएं।</p>

    <h3>उपयोगकर्ताओं को ACL Groups में असाइन करना</h3>
    <ol class="steps">
        <li><span class="menu-label">Admin</span> &rarr; <span class="menu-label">Users</span> पर जाएं।</li>
        <li>सूची में उपयोगकर्ता खोजें।</li>
        <li>उपयोगकर्ता के नाम के बगल में <span class="btn-label">Groups</span> बटन पर क्लिक करें।</li>
        <li>चेकबॉक्स के साथ सभी उपलब्ध समूह दिखाने वाला एक मोडल दिखाई देगा। वे समूह चेक करें जो आप असाइन करना चाहते हैं (जैसे, <strong>Cyber GRC</strong>, <strong>Administrator</strong>)।</li>
        <li><span class="btn-label">Save Changes</span> पर क्लिक करें।</li>
    </ol>
    <p>शिप किए गए समूहों को असाइन करने से परे, super administrators अपने स्वयं के समूह एक कस्टम अनुमति सेट के साथ बना सकते हैं &mdash; देखें <a href="#admin-acl-groups">ACL Groups &amp; Custom Access Control</a>।</p>
</div>

<div class="doc-section" id="admin-acl-groups">
    <h2>ACL Groups &amp; Custom Access Control <span class="new-badge">2.6.2 में नया</span></h2>
    <p>प्लेटफ़ॉर्म सात अंतर्निहित समूहों के साथ शिप होता है (administrator, cyber_tprm, procurement, stakeholder, auditor, cyber_grc, grc_contributors)। v2.6.2 में, <strong>super administrators</strong> अपने स्वयं के समूह भी बना सकते हैं और ठीक-ठीक ट्यून कर सकते हैं कि प्रत्येक क्या कर सकता है। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Access Control</span> &rarr; <span class="menu-label">ACL Groups</span> खोलें। कोई भी प्रशासक इस पृष्ठ को देख सकता है; केवल super administrators create, edit, और permission नियंत्रण देखते हैं।</p>

    <h3>शिप किए गए समूह सुरक्षित हैं</h3>
    <p>सात अंतर्निहित समूह <strong>System</strong> चिह्नित हैं। उन्हें हटाया या नाम बदला नहीं जा सकता, और उनकी अनुमतियाँ केवल-पढ़ने योग्य हैं &mdash; आप <span class="btn-label">View Permissions</span> खोलकर देख सकते हैं कि वे वास्तव में क्या प्रदान करते हैं, लेकिन उन्हें बदल नहीं सकते। यह उन डिफ़ॉल्ट को स्थिर रखता है जिन पर सभी निर्भर करते हैं।</p>

    <h3>एक कस्टम समूह बनाना</h3>
    <ol class="steps">
        <li><span class="btn-label">+ Create Group</span> पर क्लिक करें।</li>
        <li>एक <span class="field-label">Group Name (machine)</span> (छोटे अक्षर, संख्याएं, अंडरस्कोर &mdash; एक बार बनने के बाद यह तय हो जाता है), एक मित्रवत <span class="field-label">Display Name</span>, और एक <span class="field-label">Description</span> दर्ज करें।</li>
        <li>वैकल्पिक रूप से अपने शुरुआती बिंदु के रूप में एक मौजूदा समूह (एक System समूह सहित) को <strong>क्लोन</strong> करने के लिए <span class="field-label">Copy permissions from</span> का उपयोग करें &mdash; फिर इसे परिष्कृत करें। शून्य से बनाने के लिए इसे <em>&mdash; Start with no permissions &mdash;</em> पर छोड़ दें।</li>
        <li><span class="btn-label">Create Group</span> पर क्लिक करें।</li>
    </ol>

    <h3>अनुमति मैट्रिक्स ट्यून करना</h3>
    <p>एक कस्टम समूह का <span class="btn-label">Permissions</span> खोलें। अनुमतियाँ मॉड्यूल द्वारा समूहीकृत होती हैं (Vendor Onboarding, FAIR Analysis, Assessments, Security Rating (SRS), Annual Reviews, GRC, और Other)। प्रत्येक अनुमति को या तो <strong>Read</strong> या <strong>Read/Write</strong> के रूप में टैग किया जाता है, और प्रत्येक मॉड्यूल में तीन एक-क्लिक प्रीसेट होते हैं:</p>
    <ul>
        <li><span class="btn-label">Read</span> &mdash; उस मॉड्यूल के लिए केवल view/list/export अनुमतियाँ प्रदान करता है।</li>
        <li><span class="btn-label">Read &amp; Write</span> &mdash; सब कुछ प्रदान करता है (view <em>और</em> change)।</li>
        <li><span class="btn-label">None</span> &mdash; मॉड्यूल को साफ़ करता है।</li>
    </ul>
    <p>समाप्त होने पर <span class="btn-label">Save Permissions</span> पर क्लिक करें। <strong>Read</strong> प्रदान करना कभी write पहुंच का संकेत नहीं देता &mdash; कुछ बदलने की क्षमता हमेशा एक अलग, स्पष्ट grant होती है। सभी समूह परिवर्तन ऑडिट-लॉग किए जाते हैं।</p>
</div>

<div class="doc-section" id="admin-templates">
    <h2>Assessment Template Builder <span class="new-badge">2.6.2 में नया</span></h2>
    <p><strong>Template Builder</strong> (<span class="menu-label">Admin</span> &rarr; <span class="menu-label">Template Builder</span>) वह जगह है जहाँ प्रशासक और Cyber TPRM उपयोगकर्ता मूल्यांकन और ऑनबोर्डिंग प्रश्नावलियाँ डिज़ाइन करते हैं। एक टेम्पलेट बनाने के लिए <span class="btn-label">+ Add Section</span> और <span class="btn-label">+ Add Question</span> का उपयोग करें। कुछ v2.6.2 अतिरिक्त उल्लेखनीय हैं।</p>

    <h3>प्रश्न प्रकार और फ़ील्ड मैपिंग</h3>
    <p>एक प्रश्न के <span class="field-label">Question Type</span> में अब परिचित text, dropdown, और radio प्रकारों के अलावा <strong>Phone</strong>, <strong>VAT Number</strong>, <strong>Checkboxes</strong>, और <strong>Button Group (Multi)</strong> शामिल हैं (प्रत्येक क्या कैप्चर करता है इसके लिए देखें <a href="#custom-onboarding">कस्टम ऑनबोर्डिंग फ़ील्ड</a>)। एक प्रश्न का <span class="field-label">Field Name</span> उसके उत्तर को एक विक्रेता फ़ील्ड पर मैप करता है; एक अंतर्निहित फ़ील्ड या एक कस्टम फ़ील्ड चुनें जिसे आपने <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Field Reference</span> के अंतर्गत पंजीकृत किया है।</p>

    <h3>Certificate Upload Instructions</h3>
    <p>एक टेम्पलेट पर आप <span class="field-label">Certificate Upload Instructions</span> भर सकते हैं &mdash; वह पाठ जो एक विक्रेता को <em>&ldquo;Do you have a Certificate?&rdquo;</em> संकेत में दिखाया जाता है। यह एक टेम्पलेट को केवल ISO 27001 ही नहीं, बल्कि किसी भी प्रमाणपत्र (SOC 2 Type 2, ISO 27001, इत्यादि) को आमंत्रित करने देता है। यदि आप इसे खाली छोड़ देते हैं, तो एक सामान्य संदेश दिखाया जाता है।</p>

    <h3>ऑनबोर्डिंग टेम्पलेट पर भूमिका-आधारित दृश्यता</h3>
    <p><strong>ऑनबोर्डिंग</strong> टेम्पलेट के लिए, कस्टम सेक्शन और प्रश्न <span class="field-label">Visible to Roles</span> और <span class="field-label">Visible and Editable Roles</span> नियंत्रण रखते हैं, इसलिए आप तय करते हैं कि प्रत्येक कस्टम फ़ील्ड को कौन देख और संपादित कर सकता है। देखें <a href="#custom-onboarding">कस्टम ऑनबोर्डिंग फ़ील्ड &amp; Custom Data टैब</a>।</p>

    <h3>निष्क्रिय टेम्पलेट डिफ़ॉल्ट रूप से छुपे होते हैं</h3>
    <p>टेम्पलेट सूची केवल <strong>सक्रिय</strong> टेम्पलेट दिखाती है। यदि किसी को निष्क्रिय किया गया है, तो एक <span class="btn-label">Show Deactivated (N)</span> बटन उन्हें प्रकट करता है (और <span class="btn-label">Hide Deactivated (N)</span> पर वापस टॉगल करता है), जो एक लंबे समय तक चलने वाले tenant की सूची को वास्तव में उपयोग में आने वाले टेम्पलेट पर केंद्रित रखता है बिना सेवानिवृत्त टेम्पलेट तक पहुंच खोए।</p>
</div>

<div class="doc-section" id="admin-risk-scoring">
    <h2>जोखिम स्कोरिंग &amp; परिपक्वता कॉन्फ़िगरेशन <span class="new-badge">2.6.2 में नया</span></h2>
    <p>जोखिम रजिस्टर, FairScore हीटमैप और सभी जोखिम फ़ॉर्म में जोखिमों को कैसे प्रदर्शित और स्कोर किया जाए, यह अनुकूलित करने के लिए <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Risk Scoring</span> पर जाएं। परिवर्तन तुरंत प्रभावी होते हैं &mdash; कोई पुनरारंभ की आवश्यकता नहीं।</p>

    <h3>जोखिम बैंड</h3>
    <p>प्लेटफ़ॉर्म चार जोखिम बैंड का उपयोग करता है: <strong>Critical</strong>, <strong>High</strong>, <strong>Medium</strong>, और <strong>Low</strong>। प्रत्येक बैंड के लिए आप तीन चीजें बदल सकते हैं:</p>
    <ul>
        <li><strong>डिस्प्ले लेबल</strong> &mdash; बैज, रिपोर्ट और जोखिम रजिस्टर पर दिखाया जाने वाला नाम (उदा., अपने ISMS से मिलान के लिए "Critical" को "Very High" में बदलें)।</li>
        <li><strong>स्कोर थ्रेशोल्ड</strong> &mdash; न्यूनतम स्कोर (1&ndash;25) जो एक जोखिम को इस बैंड में आने के लिए पहुंचना होगा। थ्रेशोल्ड क्रमबद्ध रहने चाहिए: Critical &gt; High &gt; Medium। प्लेटफ़ॉर्म इसे स्वचालित रूप से लागू करता है।</li>
        <li><strong>रंग</strong> &mdash; रंग पिकर का उपयोग करें या सीधे एक हेक्स कोड टाइप करें। एक लाइव पूर्वावलोकन बैज टाइप करते समय अपडेट होता है।</li>
    </ul>
    <p>लागू करने के लिए <span class="btn-label">Save Risk Configuration</span> पर क्लिक करें। सभी मूल मान पुनर्स्थापित करने के लिए <span class="btn-label">Reset to Defaults</span> पर क्लिक करें।</p>

    <div class="callout callout-info">
        <strong>डिफ़ॉल्ट थ्रेशोल्ड:</strong> Critical &ge;20, High &ge;12, Medium &ge;6, Low &lt;6। अंतर्निहित स्कोर सूत्र (Likelihood &times; Impact, 1&ndash;25) नहीं बदलता।
    </div>

    <h3>संभावना और परिणाम स्तर के नाम</h3>
    <p>जोखिम रजिस्टर 5&times;5 मैट्रिक्स का उपयोग करता है। आप सभी पाँच संभावना स्तरों (डिफ़ॉल्ट: Rare / Unlikely / Possible / Likely / Almost Certain) और सभी पाँच परिणाम स्तरों (डिफ़ॉल्ट: Insignificant / Minor / Moderate / Major / Catastrophic) का नाम बदल सकते हैं। ये केवल डिस्प्ले लेबल हैं &mdash; अंतर्निहित संख्यात्मक मान और स्कोरिंग सूत्र अपरिवर्तित रहते हैं।</p>

    <h3>जोखिम श्रेणी नाम</h3>
    <p>सात जोखिम श्रेणी लेबल (Strategic, Operational, Financial, Compliance, Reputational, Technology, Third Party) का नाम भी बदला जा सकता है।</p>

    <h3>कॉन्फ़िगर करने योग्य परिपक्वता मॉडल (SSE-CMM / CMMI) <span class="new-badge">2.6.2 में नया</span></h3>
    <p>Risk Scoring पृष्ठ पर नीचे स्क्रॉल करें <strong>Maturity Model Settings</strong> अनुभाग तक पहुंचने के लिए। डिफ़ॉल्ट रूप से प्लेटफ़ॉर्म एक बिल्ट-इन 4-स्तर परिपक्वता स्केल (Initial / Developing / Defined / Managed) का उपयोग करता है। यह सुविधा आपको 5-स्तर की स्केल पर स्विच करने या CMMI या SSE-CMM से मिलान के लिए स्तरों का नाम बदलने देती है &mdash; बिना कुछ और बदले।</p>

    <h4>कस्टम मॉडल सक्षम करना</h4>
    <ol class="steps">
        <li><span class="field-label">Enable custom maturity model</span> टिक करें। कॉन्फ़िगरेशन फ़ील्ड टॉगल के नीचे दिखाई देते हैं।</li>
        <li><span class="field-label">Number of Maturity Levels</span> के अंतर्गत, <strong>4 levels</strong> (डिफ़ॉल्ट) या <strong>5 levels</strong> (CMMI / SSE-CMM) चुनें।</li>
        <li>प्रत्येक स्तर फ़ील्ड में अपना लेबल टाइप करें। आप प्रीसेट बटन पर भी क्लिक कर सकते हैं:
            <ul>
                <li><span class="btn-label">Apply SSE-CMM (5 levels)</span> &mdash; Performed Informally / Planned and Tracked / Well Defined / Quantitatively Controlled / Continuously Improving भरता है।</li>
                <li><span class="btn-label">Reset to Default (4 levels)</span> &mdash; मूल Initial / Developing / Defined / Managed लेबल भरता है।</li>
            </ul>
        </li>
        <li><span class="btn-label">Save Maturity Settings</span> पर क्लिक करें।</li>
    </ol>

    <h4>कॉन्फ़िगर की गई स्केल कहाँ दिखती है</h4>
    <p>सहेजने के बाद, कॉन्फ़िगर की गई स्केल हर जगह परिलक्षित होती है जहाँ परिपक्वता दिखाई देती है:</p>
    <ul>
        <li><strong>Assessment Questionnaire</strong> &mdash; परिपक्वता पिकर बटन और टूलटिप में आपके लेबल नाम दिखाता है।</li>
        <li><strong>CSF Maturity Score डैशबोर्ड</strong> &mdash; समग्र स्कोर और डोमेन स्कोर आपके कॉन्फ़िगर किए गए अधिकतम (4.0 या 5.0) के बाहर रिपोर्ट किए जाते हैं।</li>
        <li><strong>Frameworks पृष्ठ</strong> &mdash; प्रति-फ्रेमवर्क औसत परिपक्वता "X.XX / 4.00" या "X.XX / 5.00" दिखाती है।</li>
        <li><strong>Assessment PDF रिपोर्ट</strong> &mdash; टियर बॉक्स, टियर लेबल और बार चौड़ाई सभी आपके कॉन्फ़िगर किए गए स्तरों और लेबल का उपयोग करते हैं।</li>
    </ul>

    <div class="callout callout-warning">
        <strong>सुविधा बंद करने पर</strong> हर जगह डिफ़ॉल्ट 4-स्तर व्यवहार पुनर्स्थापित होता है। पहले से संग्रहीत ऐतिहासिक मूल्यांकन डेटा (परिपक्वता रेटिंग 1&ndash;4) नहीं बदलता &mdash; मौजूदा उत्तर केवल डिफ़ॉल्ट लेबल पर वापस मैप होते हैं।
    </div>
</div>

<div class="doc-section" id="workflow-rules">
    <h2>Workflow Rules <span class="new-badge">2.6.2 में नया</span></h2>
    <p>Workflow rules आपको विक्रेता के जीवनचक्र से गुज़रने पर स्वचालित क्रियाएं ट्रिगर करने देते हैं। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Workflow Rules</span> पर जाएं।</p>

    <h3>नियम कैसे काम करते हैं</h3>
    <p>प्रत्येक नियम के तीन भाग होते हैं:</p>
    <ul>
        <li><strong>Trigger</strong> &mdash; वह घटना जो नियम शुरू करती है। वर्तमान में समर्थित: <em>Vendor Approved</em> (जब किसी विक्रेता की समीक्षा स्थिति Approved में बदलती है)।</li>
        <li><strong>Condition</strong> &mdash; नियम कब चले, इस पर वैकल्पिक फ़िल्टर। <em>Always</em> का अर्थ है हर अनुमोदित विक्रेता। आप विक्रेता टियर के आधार पर भी फ़िल्टर कर सकते हैं (उदा., केवल Tier 1 विक्रेता)।</li>
        <li><strong>Action</strong> &mdash; क्या करना है (उदा., मूल्यांकन भेजें, वार्षिक समीक्षा अधिसूचना भेजें)।</li>
    </ul>

    <h3>एकाधिक लक्ष्य और चेनिंग</h3>
    <p>एक नियम एक साथ <strong>एकाधिक प्राप्तकर्ता या मूल्यांकन</strong> को लक्षित कर सकता है। आप एक श्रृंखला भी बना सकते हैं: जब नियम A की क्रिया चलती है, तो वह स्वयं नियम B ट्रिगर कर सकती है। एक लूप गार्ड अनंत श्रृंखलाओं को रोकता है।</p>

    <h3>नियम बनाना</h3>
    <ol class="steps">
        <li><span class="btn-label">+ New Rule</span> पर क्लिक करें।</li>
        <li><span class="field-label">Trigger</span> चुनें (उदा., Vendor Approved)।</li>
        <li><span class="field-label">Condition</span> सेट करें। हर विक्रेता के लिए चलाने के लिए <strong>Always</strong> चुनें, या एक फ़िल्टर जोड़ें।</li>
        <li>एक या अधिक <span class="field-label">Actions</span> जोड़ें। प्रत्येक क्रिया निर्दिष्ट करती है क्या करना है और लक्ष्य कौन है।</li>
        <li><span class="btn-label">Save Rule</span> पर क्लिक करें।</li>
    </ol>

    <div class="callout callout-info">
        <strong>दोनों अनुमोदन पथ नियम चलाते हैं।</strong> किसी विक्रेता को विक्रेता पृष्ठ और विक्रेता सूची पर bulk-approve क्रिया दोनों से अनुमोदित किया जा सकता है। Workflow rules दोनों पथों से चलते हैं।
    </div>
</div>

<div class="doc-section" id="alternate-stakeholders">
    <h2>वैकल्पिक हितधारक <span class="new-badge">2.6.2 में नया</span></h2>
    <p>एक <strong>वैकल्पिक हितधारक</strong> प्राथमिक हितधारक के साथ किसी विक्रेता को असाइन किया गया एक बैकअप संपर्क है। यह तब उपयोगी होता है जब किसी विक्रेता के आपके संगठन में दो संपर्क हों, या जब आप चाहते हों कि संबंध को सीधे प्रबंधित करने वाले व्यक्ति के साथ-साथ एक प्रबंधक को भी दृश्यता हो।</p>

    <h3>एक वैकल्पिक क्या कर सकता है</h3>
    <p>उस विक्रेता पर एक वैकल्पिक के पास प्राथमिक हितधारक जैसी लगभग समान पहुँच होती है:</p>
    <ul>
        <li>विक्रेता का ऑनबोर्डिंग पृष्ठ, दस्तावेज़ और स्थिति देखें</li>
        <li>विक्रेता को असाइन किए गए कार्य पूरे करें</li>
        <li>ऑप्ट-इन करने पर मूल्यांकन प्रतियाँ प्राप्त करें (नीचे देखें)</li>
    </ul>
    <p>एक वैकल्पिक <strong>नहीं कर सकता</strong>:</p>
    <ul>
        <li>विक्रेता को किसी अलग प्राथमिक हितधारक को पुनः असाइन करें</li>
        <li>विक्रेता को किसी अन्य उपयोगकर्ता को हैंड ऑफ करें</li>
        <li>अन्य वैकल्पिकों का प्रबंधन करें (जोड़ें, हटाएं, या बदलें)</li>
    </ul>

    <h3>वैकल्पिक असाइन करना</h3>
    <ol class="steps">
        <li>विक्रेता का पृष्ठ खोलें।</li>
        <li><strong>Stakeholder</strong> अनुभाग में, <span class="btn-label">Add Alternate</span> पर क्लिक करें।</li>
        <li>वह उपयोगकर्ता खोजें और चुनें जिसे आप वैकल्पिक के रूप में चाहते हैं।</li>
        <li><span class="btn-label">Save</span> पर क्लिक करें।</li>
    </ol>
    <p>वैकल्पिक Stakeholder अनुभाग में "Alternate" लेबल के साथ दिखाई देता है। एक विक्रेता के एक से अधिक वैकल्पिक हो सकते हैं।</p>

    <h3>वैकल्पिकों के लिए मूल्यांकन प्रतियाँ</h3>
    <p>विक्रेता मूल्यांकन भेजते समय, एक प्रशासक <span class="field-label">Also send a copy to alternates</span> टिक कर सकता है। यदि टिक किया जाता है, तो उस विक्रेता के प्रत्येक वैकल्पिक हितधारक को स्वतंत्र रूप से पूरा करने के लिए मूल्यांकन की अपनी प्रति मिलती है।</p>
</div>

<div class="doc-section" id="admin-ai-costs">
    <h2>AI उपयोग &amp; लागत सीमाएं <span class="new-badge">New in 2.6.2</span></h2>
    <p>AI प्लेटफ़ॉर्म सेटिंग प्रबंधित करने और खर्च पर नज़र रखने के लिए <span class="menu-label">Admin</span> &rarr; <span class="menu-label">API Integration</span> पर जाएं।</p>
    <h3>उपयोग ट्रैकिंग</h3>
    <p><strong>AI Usage, Cost and Monthly Limit</strong> कार्ड वर्तमान माह के लिए प्लेटफ़ॉर्म (OpenWebUI, LibreChat, Custom, Anthropic, OpenAI) के अनुसार टोकन उपयोग कुल दिखाता है। प्रत्येक प्लेटफ़ॉर्म के लिए आप प्रति 1,000 टोकन (इनपुट और आउटपुट अलग-अलग) लागत दरें दर्ज कर सकते हैं ताकि सिस्टम USD में मासिक खर्च का अनुमान लगा सके।</p>
    <h3>मासिक बजट सीमा</h3>
    <p>USD में मासिक बजट सीमा निर्धारित करें। जब अनुमानित खर्च सीमा तक पहुंच जाता है, तो AI-संचालित सुविधाएं (ऑटो-फ़िल, गोपनीयता समीक्षा, AI नियम मूल्यांकन) महीने के बाकी समय के लिए रोक दी जाती हैं। सीमा प्रत्येक माह की पहली तारीख को स्वचालित रूप से रीसेट होती है। सीमा पूरी तरह अक्षम करने के लिए <strong>0</strong> पर सेट करें।</p>
    <p>दरें और सीमा एक साथ सहेजे जाते हैं जब आप <span class="btn-label">Save</span> क्लिक करते हैं।</p>
    <div class="callout callout-info">
        <strong>गोपनीयता नोट:</strong> AI प्रदाता को भेजी गई मूल्यांकन सामग्री और विक्रेता डेटा आपके प्लेटफ़ॉर्म की AI गोपनीयता सेटिंग और AI प्रदाता के साथ आपके समझौते द्वारा नियंत्रित है। उन सेटिंग की समीक्षा <span class="menu-label">Admin</span> &rarr; <span class="menu-label">API Integration</span> के अंतर्गत करें।
    </div>
</div>

<div class="doc-section" id="admin-email">
    <h2>Email Configuration</h2>
    <p>ईमेल अधिसूचनाएं भेजने के लिए SMTP सेटिंग कॉन्फ़िगर करें। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Email</span> पर जाएं। सेटिंग में SMTP होस्ट, पोर्ट, उपयोगकर्ता नाम, पासवर्ड, एन्क्रिप्शन विधि (TLS/SSL), और प्रेषक पता शामिल हैं।</p>
</div>

<div class="doc-section" id="admin-saml">
    <h2>SAML / SSO</h2>
    <p><strong>केवल सुपर एडमिनिस्ट्रेटर ही यह पेज खोल सकता है।</strong></p>
    <p>SAML 2.0 का उपयोग करके Single Sign-On कॉन्फ़िगर करें। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML</span> पर जाएं। यह उपयोगकर्ताओं को आपके संगठन के identity provider (Okta, Azure AD, आदि) का उपयोग करके लॉग इन करने की अनुमति देता है।</p>
    <ol class="steps">
        <li><span class="field-label">Enable SAML 2.0</span> टिक करें।</li>
        <li>सभी आवश्यक Identity Provider फ़ील्ड (<span class="field-label">IdP Entity ID</span>, <span class="field-label">IdP Single Sign-On URL</span>, <span class="field-label">IdP X.509 Certificate</span>) और Service Provider फ़ील्ड (<span class="field-label">SP Entity ID</span>, <span class="field-label">SP ACS URL</span>) भरें। SSO केवल तभी सक्रिय होता है जब इन <strong>सभी</strong> को भरा जाता है &mdash; आंशिक रूप से पूर्ण फ़ॉर्म अक्षम रहता है।</li>
        <li><span class="btn-label">Save</span> पर क्लिक करें।</li>
    </ol>

    <h3>स्थानीय लॉगिन और SSO एक साथ चलाना</h3>
    <p>डिफ़ॉल्ट रूप से, SSO सक्षम करने से स्थानीय username/password फ़ॉर्म <strong>बंद नहीं</strong> होता &mdash; लॉगिन पृष्ठ एक <strong>Sign in with SSO</strong> बटन <em>और</em> एक स्थानीय साइन-इन विकल्प दोनों दिखाता है, इसलिए दोनों एक साथ काम करते हैं। यह व्यवहार एक एकल स्थानीय-लॉगिन स्विच द्वारा नियंत्रित होता है:</p>
    <table>
        <tr><th>मोड</th><th>उपयोगकर्ता क्या देखते हैं</th></tr>
        <tr><td><strong>Local login enabled</strong> (डिफ़ॉल्ट)</td><td>SSO बटन <em>और</em> username/password फ़ॉर्म। दोनों एक साथ चलाने के लिए इसका उपयोग करें।</td></tr>
        <tr><td><strong>Local login disabled</strong> (केवल-SSO)</td><td>SSO सामान्य उपयोगकर्ताओं के लिए एकमात्र रास्ता है। नामित <strong>break-glass admin</strong> खाता अभी भी स्थानीय रूप से साइन इन कर सकता है, इसलिए एक टूटा हुआ identity provider कभी भी सभी को लॉक नहीं कर सकता।</td></tr>
    </table>
    <p>यदि SAML वास्तव में कॉन्फ़िगर नहीं किया गया है, तो स्विच को अनदेखा किया जाता है और स्थानीय लॉगिन हमेशा उपलब्ध रहता है (anti-lockout सुरक्षा जाल)।</p>

    <h3>Break-glass: SAML और स्थानीय लॉगिन एक साथ अनुमति दें (config फ़ाइल) <span class="new-badge">2.6.2 में नया</span></h3>
    <p>स्थानीय-लॉगिन स्विच दो तरीकों से सेट किया जा सकता है। config-file सेटिंग, जब मौजूद हो, <strong>डेटाबेस मान पर प्राथमिकता लेती है</strong> &mdash; एक break-glass नियंत्रण जिसे डेटाबेस पहुंच की आवश्यकता नहीं है, इसलिए आप हमेशा स्थानीय लॉगिन पुनर्स्थापित कर सकते हैं भले ही SSO खराब हो।</p>
    <table>
        <tr><th>कहाँ</th><th>कैसे</th></tr>
        <tr><td>Admin &rarr; SAML पृष्ठ</td><td><strong>Connection Settings</strong> कार्ड में, <span class="field-label">Allow local username/password login (in addition to SSO)</span> टिक या अनटिक करें और <span class="btn-label">Save SAML Configuration</span> पर क्लिक करें। यह <code>local_login_enabled</code> सेटिंग लिखता है (डिफ़ॉल्ट रूप से सक्षम) &mdash; कोई SQL आवश्यक नहीं।</td></tr>
        <tr><td>Config फ़ाइल (सेट होने पर जीतती है)</td><td><code>config/config.php</code> में, <code>auth</code> ब्लॉक के अंतर्गत, स्थानीय लॉगिन हमेशा उपलब्ध रखने के लिए <code>'local_login_enabled' =&gt; true</code> सेट करें (दोनों local + SSO), या केवल-SSO के लिए <code>false</code>। यह ऊपर के टॉगल को <strong>ओवरराइड</strong> करता है; जब यह सेट होता है, SAML पृष्ठ पर चेकबॉक्स केवल-पढ़ने योग्य दिखाया जाता है। इसे UI से फिर से प्रबंधित करने के लिए लाइन हटाएं। <code>config.php</code> संपादित करने के बाद कंटेनर पुनरारंभ करें।</td></tr>
    </table>
    <p>किसी डेटाबेस परिवर्तन के बिना <strong>दोनों SAML और स्थानीय लॉगिन</strong> चलाने के लिए, ऊपर के अनुसार SAML कॉन्फ़िगर करें और <code>config/config.php</code> के <code>auth</code> ब्लॉक में यह जोड़ें, फिर कंटेनर पुनरारंभ करें:</p>
    <pre><code>'auth' =&gt; [
    // ...
    // Break-glass: true = local login always available alongside SSO;
    // false = SSO-only (break-glass admin can still log in locally).
    'local_login_enabled' =&gt; true,
],</code></pre>
</div>

<div class="doc-section" id="admin-ai">
    <h2>AI Integration</h2>
    <p>मूल्यांकन नोट परिष्कृत करना, नियंत्रण सुझाव, विक्रेता टिप्पणी, AI-सहायक FAIR जोखिम विश्लेषण और रिपोर्ट भाषा सहायता सहित AI-संचालित सुविधाएं सक्षम करें। एक प्रदाता चुनने और उसकी API कुंजी दर्ज करने के लिए <span class="menu-label">Admin</span> &rarr; <span class="menu-label">AI Platform</span> पर जाएं। एक समय में केवल एक प्लेटफ़ॉर्म सक्रिय होता है।</p>
    <p>समर्थित AI प्लेटफ़ॉर्म:</p>
    <ul>
        <li><strong>Anthropic (Claude)</strong> <span class="new-badge">2.6.2 में नया</span> &mdash; Claude के native API से सीधे जुड़ता है (जैसे <code>claude-opus-4-8</code>)। अपनी Anthropic API कुंजी पेस्ट करें; endpoint डिफ़ॉल्ट रूप से मानक Messages URL पर होता है। लाइव <strong>web search</strong> का समर्थन करता है, इसलिए Breach Alerts और OSINT स्कैन वर्तमान, उद्धृत स्रोतों पर आधारित होते हैं।</li>
        <li><strong>OpenAI (ChatGPT)</strong> <span class="new-badge">2.6.2 में नया</span> &mdash; OpenAI से सीधे जुड़ता है (जैसे <code>gpt-4o</code>)। अपनी OpenAI API कुंजी पेस्ट करें। Breach &amp; OSINT स्कैन के लिए यह एक वेब-खोज-सक्षम मॉडल (डिफ़ॉल्ट <code>gpt-4o-search-preview</code>) का उपयोग करता है ताकि वे स्कैन लाइव स्रोतों पर आधारित हों।</li>
        <li><strong>OpenWebUI</strong> &mdash; एक OpenAI-संगत endpoint के विरुद्ध JWT bearer token।</li>
        <li><strong>LibreChat</strong> &mdash; API-key auth, agent-based; agent अपना मॉडल और sampling प्रबंधित करता है।</li>
        <li><strong>Custom</strong> &mdash; किसी अन्य OpenAI-संगत (या orchestrator) endpoint के लिए curl-style headers + body template पेस्ट करें।</li>
    </ul>
    <p><strong>मॉडल चुनना &amp; लोड करना:</strong> एक कुंजी दर्ज करने और <strong>सहेजने</strong> के बाद, उस प्लेटफ़ॉर्म के कार्ड पर <span class="btn-label">Load Models</span> पर क्लिक करें उपलब्ध मॉडल सूची लाने के लिए (OpenWebUI / LibreChat / OpenAI)। Anthropic के लिए, मॉडल नाम सीधे टाइप करें (जैसे <code>claude-opus-4-8</code>)।</p>
    <p><strong>Breach Alerts grounding:</strong> Breach &amp; OSINT स्कैनर को एक ऐसे प्रदाता की आवश्यकता है जो वेब खोज सके। <strong>Anthropic (Claude)</strong> और <strong>OpenAI (ChatGPT)</strong> दोनों मूल रूप से ground करते हैं; OpenWebUI / LibreChat तभी ground करते हैं जब अंतर्निहित agent में ब्राउज़िंग हो; Custom प्लेटफ़ॉर्म केवल तभी ground करता है जब Web Search URL कॉन्फ़िगर किया गया हो।</p>
    <p>सक्रिय AI प्रदाता <strong>मूल्यांकन प्रश्नों के स्वचालित अनुवाद</strong> को भी संचालित करता है (देखें <a href="#language">अपनी भाषा बदलना</a>)।</p>
</div>

<div class="doc-section" id="admin-updates">
    <h2>प्लेटफ़ॉर्म अपडेट करना <span class="new-badge">2.6.2 में नया</span></h2>
    <p>प्रशासक प्लेटफ़ॉर्म के अंदर से नए संस्करणों की जांच कर सकते हैं और लागू कर सकते हैं। <span class="menu-label">Admin</span> &rarr; <span class="menu-label">Version</span> पर जाएं।</p>
    <ol class="steps">
        <li><strong>Current Status</strong> कार्ड आपका <span class="field-label">Installed Version</span> और क्या कोई नया उपलब्ध है दिखाता है।</li>
        <li>पुष्टि करें कि <span class="field-label">Registry Hostname</span> सही है (आपकी image रजिस्ट्री), फिर <span class="btn-label">Check for Updates</span> पर क्लिक करें।</li>
        <li>यदि एक नया संस्करण सूचीबद्ध है, तो इसे लागू करने के लिए ऑन-स्क्रीन <strong>Upgrade</strong> क्रिया का पालन करें।</li>
    </ol>
    <figure class="doc-figure">
        <img src="app/docs/admin-version.png?v=20260711" alt="Version Management page showing installed version 2.6.2" loading="lazy">
        <figcaption><strong>Admin &rarr; Version.</strong> यहाँ इंस्टॉल किया गया संस्करण <strong>v2.6.2</strong> है और प्लेटफ़ॉर्म रिपोर्ट करता है कि यह अद्यतित है। यह वह जगह भी है जहाँ आप पुष्टि करते हैं कि यह मार्गदर्शिका किस संस्करण पर लागू होती है।</figcaption>
    </figure>
</div>


<!-- ================================================================
     FAQ (SEARCHABLE)
     ================================================================ -->
<div class="doc-section" id="faq">
    <h2>अक्सर पूछे जाने वाले प्रश्न</h2>
    <p>प्रश्नों को तुरंत फ़िल्टर करने के लिए नीचे एक कीवर्ड टाइप करें &mdash; उदाहरण के लिए <em>भाषा</em>, <em>VID</em>, <em>onboard</em>, <em>Grip</em>, या <em>पासवर्ड</em>।</p>
    <div class="faq-search-wrap">
        <input type="text" id="faqSearch" class="faq-search" placeholder="Search the FAQ&hellip;" aria-label="Search frequently asked questions" autocomplete="off">
    </div>
    <p class="faq-count" id="faqCount"></p>
    <div id="faqList">

        <details class="faq-item"><summary>क्या उपयोगकर्ता SSO और स्थानीय पासवर्ड दोनों से एक साथ साइन इन कर सकते हैं?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>हाँ। SAML/SSO सक्षम करने से डिफ़ॉल्ट रूप से स्थानीय लॉगिन बंद <strong>नहीं</strong> होता &mdash; लॉगिन पृष्ठ एक <strong>Sign in with SSO</strong> बटन और एक स्थानीय username/password विकल्प एक साथ दिखाता है। आप इसे <span class="menu-label">Admin</span> &rarr; <span class="menu-label">SAML</span> पृष्ठ पर <strong>Allow local username/password login</strong> चेकबॉक्स से नियंत्रित करते हैं (दोनों चलाने के लिए टिक रखें; केवल-SSO के लिए अनटिक करें, जहाँ break-glass admin अभी भी स्थानीय रूप से लॉग इन कर सकता है)। बिना-डेटाबेस break-glass नियंत्रण के लिए, वही सेटिंग <code>config/config.php</code> में <code>'local_login_enabled' =&gt; true</code> के माध्यम से बाध्य की जा सकती है, जो चेकबॉक्स को ओवरराइड करती है। देखें <a href="#admin-saml">SAML / SSO</a>।</p></div></details>

        <details class="faq-item"><summary>SSO गलत तरीके से कॉन्फ़िगर है और कोई लॉग इन नहीं कर सकता। मैं वापस कैसे पहुंचूं?<span class="faq-tag">SSO</span></summary>
            <div class="faq-body"><p>break-glass नियंत्रण का उपयोग करें: <code>config/config.php</code> में, <code>auth</code> ब्लॉक के अंतर्गत, <code>'local_login_enabled' =&gt; true</code> सेट करें और कंटेनर पुनरारंभ करें। यह डेटाबेस सेटिंग की परवाह किए बिना स्थानीय username/password फ़ॉर्म पुनः सक्षम करता है, ताकि आप साइन इन कर सकें और SAML कॉन्फ़िगरेशन ठीक कर सकें। देखें <a href="#admin-saml">SAML / SSO</a>।</p></div></details>

        <details class="faq-item"><summary>मैं प्लेटफ़ॉर्म की भाषा कैसे बदलूं?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p><strong>Profile</strong> (ऊपरी-दाएं) पर क्लिक करें, <strong>Language Preference</strong> कार्ड खोलें, अपनी भाषा चुनें और <strong>Update Language</strong> पर क्लिक करें। यह केवल आपकी अपनी स्क्रीन बदलता है। देखें <a href="#language">अपनी भाषा बदलना</a>।</p></div></details>

        <details class="faq-item"><summary>कौन सी भाषाएं समर्थित हैं?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>English, Spanish, Italian, Ukrainian, Chinese (Simplified), Hindi, French और Portuguese। आपका प्रशासक तय करता है कि इनमें से कौन सी आपकी सूची में दिखाई देती हैं; English हमेशा उपलब्ध है।</p></div></details>

        <details class="faq-item"><summary>मैंने अपनी भाषा बदली लेकिन कुछ टेक्स्ट अभी भी English में है। क्यों?<span class="faq-tag">Language</span></summary>
            <div class="faq-body"><p>भाषा बदलने के बाद भी कुछ अलग-अलग चीज़ें English में रह सकती हैं:</p>
            <ul>
                <li><strong>इंटरफ़ेस टेक्स्ट जिसका अभी तक अनुवाद नहीं हुआ है।</strong> मेनू, बटन और लेबल वहाँ अनुवादित होते हैं जहाँ आपकी भाषा के लिए अनुवाद मौजूद है। यदि किसी विशेष स्ट्रिंग का अभी तक आपकी भाषा में अनुवाद नहीं हुआ है, तो वह रिक्त दिखाने के बजाय English पर वापस चली जाती है &mdash; इसलिए आपको कभी-कभी कोई English लेबल दिख सकता है।</li>
                <li><strong>जो कुछ भी टाइप किया गया था।</strong> जो सामग्री आप या आपके विक्रेता दर्ज करते हैं &mdash; विक्रेता नाम, नोट, अपलोड किए गए दस्तावेज़ नाम, मुक्त-पाठ उत्तर &mdash; वह ठीक वैसे ही दिखाई जाती है जैसे यह लिखी गई थी, जिस भी भाषा में थी।</li>
                <li><strong>AI प्रदाता के बिना मूल्यांकन प्रश्न।</strong> विक्रेता मूल्यांकन <em>प्रश्न</em> पाठ स्वचालित रूप से केवल तभी अनुवादित होता है जब आपके प्रशासक ने एक AI प्रदाता कॉन्फ़िगर किया हो; उसके बिना, प्रश्न उसी भाषा में रहते हैं जिसमें वे लिखे गए थे। संग्रहीत उत्तर मान हमेशा English में रहते हैं ताकि स्कोरिंग सुसंगत रहे।</li>
                <li><strong>ईमेल और कुछ तृतीय-पक्ष घटक</strong> आपकी भाषा सेटिंग द्वारा नियंत्रित नहीं होते।</li>
            </ul>
            <p>यदि आप कोई इंटरफ़ेस लेबल देखते हैं जिसका अनुवाद होना चाहिए लेकिन नहीं है, तो अपने प्रशासक को बताएं ताकि गायब टेक्स्ट जोड़ा जा सके।</p></div></details>

        <details class="faq-item"><summary>मैं अपने विक्रेता को समीक्षा के लिए सबमिट क्यों नहीं कर सकता?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>एक विक्रेता केवल तभी सबमिट किया जा सकता है जब उसने <strong>Procurement Onboarding</strong> (<strong>Yes</strong> पर सेट) पूरी कर ली हो और 4&ndash;8 अंकों का एक वैध <strong>Vendor ID (VID)</strong> हो। विक्रेता खोलें, <strong>Vendor Information</strong> कार्ड पर दोनों भरें, सहेजें, फिर <strong>Submit for Review</strong> पर क्लिक करें। देखें <a href="#onboarding-workflow">Vendor Onboarding</a> और <a href="#troubleshooting">Troubleshooting</a>।</p></div></details>

        <details class="faq-item"><summary>Vendor ID (VID) क्या है और मुझे यह कहाँ से मिलेगा?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>VID एक 4&ndash;8 अंकीय संख्या है जो विक्रेता के ऑनबोर्ड होने पर आपकी खरीद प्रणाली द्वारा विक्रेता को असाइन की जाती है। यह यहाँ विक्रेता को आपके खरीद और वित्त रिकॉर्ड से जोड़ता है। यदि आपके पास एक नहीं है, तो विक्रेता ने अभी तक खरीद ऑनबोर्डिंग पूरी नहीं की है।</p></div></details>

        <details class="faq-item"><summary>मेरे विक्रेता पर फ़ील्ड "VSU Onboarded" कहती है, लेकिन मार्गदर्शिका "Procurement Onboarding" कहती है। कौन सी सही है?<span class="faq-tag">Onboarding</span></summary>
            <div class="faq-body"><p>वे एक ही फ़ील्ड हैं। इसे v2.6.2 में स्पष्ट <strong>"Procurement Onboarding"</strong> नाम दिया गया था। यदि आपकी स्क्रीन अभी भी <strong>"VSU Onboarded"</strong> दिखाती है, तो आपका इंस्टेंस अभी तक नवीनतम v2.6.2 image में अपग्रेड नहीं हुआ है &mdash; व्यवहार समान है।</p></div></details>

        <details class="faq-item"><summary>एक विक्रेता के लिए "AI Review" का क्या अर्थ है?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>यह उन विक्रेताओं के लिए एक अलग समीक्षा स्थिति है जिनकी सेवाएं AI का उपयोग करती हैं, ताकि उन्हें सामान्य समीक्षाओं से अलग ट्रैक किया जा सके। एक Cyber TPRM उपयोगकर्ता या एडमिन <strong>Force AI Review</strong> लिंक के साथ एक विक्रेता को इसमें ले जाता है। देखें <a href="#ai-review">विक्रेताओं के लिए AI Review</a>।</p></div></details>

        <details class="faq-item"><summary>मुझे "Force AI Review" लिंक नहीं दिख रहा। क्यों?<span class="faq-tag">AI Review</span></summary>
            <div class="faq-body"><p>यह केवल तभी दिखाई देता है जब आप अनुमोदन अनुमति के साथ विक्रेता संपादित कर रहे हों, विक्रेता का <strong>Services Use AI</strong> फ़ील्ड <strong>Yes</strong> हो, और विक्रेता पहले से AI Review में न हो।</p></div></details>

        <details class="faq-item"><summary>Procurement Cyber Status पृष्ठ क्या है?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>एक सरल-भाषा पृष्ठ (<strong>TPRM &rarr; Procurement &rarr; Cyber Status</strong>) जहाँ खरीद देख सकती है कि साइबर टीम किन विक्रेताओं की समीक्षा कर रही है और साइबर टीम द्वारा पोस्ट किए गए दिनांकित अपडेट पढ़ सकती है। देखें <a href="#procurement-cyber-status">Procurement Cyber Status</a>।</p></div></details>

        <details class="faq-item"><summary>खरीद को अपडेट ईमेल कैसे मिलते हैं?<span class="faq-tag">Procurement</span></summary>
            <div class="faq-body"><p>एक प्रशासक <strong>Admin &rarr; Email Settings</strong> के अंतर्गत <strong>Procurement Update Digest</strong> चालू करता है और प्राप्तकर्ता पते जोड़ता है। यह साप्ताहिक ईमेल किया जाता है (डिफ़ॉल्ट रूप से सोमवार सुबह 7:00 बजे) और मांग पर भी भेजा जा सकता है।</p></div></details>

        <details class="faq-item"><summary>Grip क्या है और यह यहाँ क्या करता है?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>Grip Security आपके संगठन में उपयोग किए जाने वाले SaaS ऐप्स खोजता है। जब कनेक्ट किया जाता है (<strong>Admin &rarr; Shadow SaaS</strong>), तो प्लेटफ़ॉर्म स्वचालित रूप से उन ऐप्स, उनकी उपयोगकर्ता गणनाएं, जोखिम स्कोर और अलर्ट आपकी Shadow SaaS सूची में खींचता है। देखें <a href="#shadow-saas-grip">Grip Shadow SaaS Integration</a>।</p></div></details>

        <details class="faq-item"><summary>Grip और Hero एकीकरण के बीच क्या अंतर है?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>दोनों एक तृतीय-पक्ष खोज सेवा &mdash; Grip Security या HERO Security &mdash; से एक ही Shadow SaaS सूची फीड करते हैं &mdash; और दोनों Zscaler ब्लॉकिंग और Scheduled Rehydration जॉब साझा करते हैं। वे <strong>परस्पर अनन्य</strong> हैं: एक सक्षम करने से दूसरा अक्षम हो जाता है, इसलिए आप जो भी प्रदाता आपका संगठन उपयोग करता है वह चलाते हैं। देखें <a href="#shadow-saas-hero">Hero Shadow SaaS Integration</a>।</p></div></details>

        <details class="faq-item"><summary>मेरा Grip "Test Connection" विफल रहा। मुझे क्या जांचना चाहिए?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>पुष्टि करें कि <strong>Server (Tenant Base URL)</strong> <code>/public/saas</code> में समाप्त होता है, कि <strong>API Token</strong> वर्तमान है, और कि आपका सर्वर Grip endpoint तक पहुंच सकता है। एक token त्रुटि <em>"Unauthorized — token rejected"</em> रिपोर्ट करती है; एक URL त्रुटि <em>"Endpoint not found — check base URL"</em> रिपोर्ट करती है।</p></div></details>

        <details class="faq-item"><summary>Zscaler एकीकरण क्या करता है?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p>जब आप एक अनुचित ऐप को <strong>Deny</strong> करते हैं, तो प्लेटफ़ॉर्म उसके वेब डोमेन को आपके Zscaler खाते में एक ब्लॉकिंग URL Category में जोड़ सकता है ताकि लोग इसे नहीं पहुंच सकें। बाद में <strong>Allow</strong> क्लिक करने से ब्लॉक हट जाता है। देखें <a href="#zscaler">Zscaler Blocking Integration</a>।</p></div></details>

        <details class="faq-item"><summary>Shadow SaaS ऐप पर Allow, Deny और Dismiss के बीच क्या अंतर है?<span class="faq-tag">Integrations</span></summary>
            <div class="faq-body"><p><strong>Allow</strong> ऐप को एक विक्रेता के रूप में ऑनबोर्ड करना शुरू करता है; <strong>Deny</strong> इसे अनुचित चिह्नित करता है (और Zscaler में इसे ब्लॉक कर सकता है); <strong>Dismiss</strong> इसे सूची से छुपाता है। Dismissed ऐप्स भविष्य के sync के बाद भी dismissed रहते हैं।</p></div></details>

        <details class="faq-item"><summary>GRC मॉड्यूल कौन देख सकता है?<span class="faq-tag">Access</span></summary>
            <div class="faq-body"><p><strong>Administrator</strong>, <strong>Cyber GRC</strong>, या <strong>Auditor</strong> समूहों के उपयोगकर्ता। यदि आप इसे नहीं देखते हैं, तो अपने प्रशासक से इनमें से किसी एक समूह में आपको जोड़ने के लिए कहें। देखें <a href="#roles">उपयोगकर्ता भूमिकाएं &amp; अनुमतियाँ</a>।</p></div></details>

        <details class="faq-item"><summary>मैं दो-कारक प्रमाणीकरण (2FA) कैसे चालू करूं?<span class="faq-tag">Account</span></summary>
            <div class="faq-body"><p><strong>Profile</strong> खोलें और इसे Google Authenticator या Microsoft Authenticator जैसे authenticator ऐप के साथ सक्षम करने के लिए <strong>Two-Factor Authentication (TOTP)</strong> कार्ड का उपयोग करें।</p></div></details>

        <details class="faq-item"><summary>क्या मैं इस दस्तावेज़ीकरण को सहेज या प्रिंट कर सकता हूं?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>हाँ। इस पृष्ठ के शीर्ष पर <strong>Download PDF</strong> पर क्लिक करें। यह कवर पृष्ठ, विषय-सूची और पृष्ठ संख्याओं के साथ एक स्वरूपित दस्तावेज़ तैयार करता है।</p></div></details>

        <details class="faq-item"><summary>मैं कैसे जानूं कि मैं किस संस्करण पर चल रहा हूं?<span class="faq-tag">General</span></summary>
            <div class="faq-body"><p>प्रशासक <strong>Admin &rarr; Version</strong> जांच सकते हैं। यह मार्गदर्शिका <strong>v2.6.2</strong> का वर्णन करती है। देखें <a href="#admin-updates">प्लेटफ़ॉर्म अपडेट करना</a>।</p></div></details>

    </div>
    <p class="faq-no-results" id="faqNoResults">आपकी खोज से कोई प्रश्न मेल नहीं खाता। एक अलग कीवर्ड आज़माएं।</p>
</div>


<!-- ================================================================
     TROUBLESHOOTING
     ================================================================ -->
<div class="doc-section" id="troubleshooting">
    <h2>Troubleshooting</h2>

    <h3>खरीद के माध्यम से ऑनबोर्डिंग क्यों मायने रखती है (VID &amp; Procurement Onboarding नियम)</h3>
    <p>यह सबसे आम चीज़ है जो एक विक्रेता को आगे बढ़ने से रोकती है, इसलिए इसे समझना उचित है। प्लेटफ़ॉर्म <strong>तब तक एक विक्रेता को साइबर समीक्षा के लिए सबमिट करने की अनुमति नहीं देगा</strong> जब तक विक्रेता पर दो खरीद तथ्य दर्ज नहीं हैं:</p>
    <ul>
        <li><strong>Procurement Onboarding = Yes</strong> &mdash; पुष्टि कि विक्रेता को आपके संगठन की खरीद प्रक्रिया के माध्यम से स्थापित और सत्यापित किया गया है।</li>
        <li>एक वैध <strong>Vendor ID (VID)</strong> &mdash; 4&ndash;8 अंकीय संख्या जो खरीद विक्रेता को असाइन करती है।</li>
    </ul>
    <p>यह क्यों लागू करें? क्योंकि VID साझा कुंजी है जो इस विक्रेता को खरीद, वित्त और अनुबंध रिकॉर्ड से जोड़ती है। यदि साइबर टीम ने एक ऐसे विक्रेता की समीक्षा और अनुमोदन किया जिसे खरीद ने कभी ऑनबोर्ड नहीं किया था, तो आप डुप्लिकेट या "भूत" विक्रेताओं के साथ समाप्त होंगे, सुरक्षा कार्य जिसे वास्तविक खरीद आदेश से नहीं जोड़ा जा सकता, और ऐसी रिपोर्ट जो मेल नहीं खातीं। पहले खरीद ऑनबोर्डिंग आवश्यक करने से सुरक्षा समीक्षा और खरीद रिकॉर्ड दोनों एक ही, वास्तविक विक्रेता की ओर इशारा करते हैं।</p>
    <div class="callout callout-warning">
        <strong>इसे ठीक करें:</strong> विक्रेता खोलें, और <strong>Vendor Information</strong> कार्ड पर <strong>Procurement Onboarding</strong> को <strong>Yes</strong> पर सेट करें और अपने खरीद प्रणाली से 4&ndash;8 अंकीय <strong>Vendor ID (VID)</strong> दर्ज करें। सहेजें, फिर <strong>Submit for Review</strong> फिर से क्लिक करें। यदि आपके पास अभी तक VID नहीं है, तो विक्रेता ने खरीद ऑनबोर्डिंग पूरी नहीं की है &mdash; वहाँ से शुरू करें।
    </div>

    <h3>सामान्य समस्याएं और उन्हें कैसे हल करें</h3>
    <table class="doc-table">
        <tr><th>लक्षण</th><th>संभावित कारण &amp; सुधार</th></tr>
        <tr><td>"Cannot submit: Vendor must be onboarded at VSU before submission&hellip;"</td><td><strong>Procurement Onboarding</strong> फ़ील्ड <strong>Yes</strong> पर सेट नहीं है। Vendor Information कार्ड पर इसे Yes पर सेट करें और सहेजें।</td></tr>
        <tr><td>"Cannot submit: A valid Vendor ID (VID) is required (4-8 digits)&hellip;"</td><td><strong>Vendor ID</strong> गायब है या 4&ndash;8 अंक नहीं है। खरीद से एक वैध VID दर्ज करें।</td></tr>
        <tr><td>"Only draft requests can be submitted for review."</td><td>विक्रेता पहले से Draft से आगे है। आप केवल उस अनुरोध को सबमिट कर सकते हैं जो अभी भी <strong>Draft</strong> स्थिति में है।</td></tr>
        <tr><td><strong>Submit for Review</strong> बटन दिखाई नहीं दे रहा</td><td>यह केवल <strong>Draft</strong> में विक्रेताओं के लिए दिखाई देता है जब आपके पास संपादन अनुमति हो।</td></tr>
        <tr><td>"AI Review can only be forced for vendors whose services use AI."</td><td>AI Review बाध्य करने से पहले विक्रेता पर <strong>Services Use AI</strong> को <strong>Yes</strong> पर सेट करें।</td></tr>
        <tr><td>मुझे साइडबार में GRC मॉड्यूल नहीं दिख रहा</td><td>आपको <strong>Administrator</strong>, <strong>Cyber GRC</strong>, या <strong>Auditor</strong> समूह में होना चाहिए। किसी प्रशासक से पूछें।</td></tr>
        <tr><td>मेरी भाषा परिवर्तन नहीं टिकी</td><td>सुनिश्चित करें कि आपने <strong>Update Language</strong> पर क्लिक किया (न केवल ड्रॉप-डाउन बदला), और कि आपके प्रशासक द्वारा भाषा सक्षम है।</td></tr>
        <tr><td>Grip "Test Connection" विफल हुआ</td><td>जांचें कि बेस URL <code>/public/saas</code> में समाप्त होती है और API token वैध और वर्तमान है।</td></tr>
        <tr><td>Shadow SaaS ऐप को Deny करने से Zscaler में ब्लॉक नहीं हुआ</td><td>Zscaler ब्लॉकिंग सक्षम और कॉन्फ़िगर होनी चाहिए, और नामित <strong>URL Category</strong> Zscaler में पहले से मौजूद होनी चाहिए।</td></tr>
        <tr><td>खरीद को digest ईमेल नहीं मिली</td><td>पुष्टि करें कि <strong>Admin &rarr; Email Settings</strong> के अंतर्गत प्राप्तकर्ताओं के साथ digest सक्षम है, और कि <strong>Admin &rarr; Email</strong> SMTP सेटिंग सही हैं।</td></tr>
        <tr><td>Upgrade बटन "Could not fetch manifest" कहता है</td><td>आपकी image रजिस्ट्री तक पहुंचने में रजिस्ट्री/नेटवर्क समस्या। <strong>Admin &rarr; Version</strong> के अंतर्गत <strong>Registry Hostname</strong> सत्यापित करें और कि होस्ट इसे पहुंच सकता है।</td></tr>
    </table>
    <div class="callout callout-info">
        <strong>अभी भी अटके हैं?</strong> स्क्रीन पर सटीक संदेश और आप किस पृष्ठ पर थे, नोट करें, फिर अपने प्लेटफ़ॉर्म प्रशासक से संपर्क करें। प्रशासक विवरण के लिए <strong>Admin &rarr; Activity Log</strong> की समीक्षा कर सकते हैं।
    </div>
</div>


<!-- ================================================================
     GLOSSARY
     ================================================================ -->
<div class="doc-section" id="glossary">
    <h2>शब्दावली</h2>
    <table class="doc-table">
        <tr><th>शब्द</th><th>परिभाषा</th></tr>
        <tr><td><strong>ACL</strong></td><td>Access Control List &mdash; परिभाषित करता है कि किसी समूह के उपयोगकर्ता कौन सी क्रियाएं कर सकते हैं</td></tr>
        <tr><td><strong>Action Plan</strong></td><td>अनुवर्ती क्रियाएं (संपर्क, मूल्यांकन भेजना, वार्षिक समीक्षा बाध्य करना) शेड्यूल करने के लिए एक प्रति-विक्रेता टैब, नियत तिथियों, स्वामियों और स्थिति नोट के साथ; Vendor Remediation Schedule जॉब द्वारा दैनिक फायर किया जाता है</td></tr>
        <tr><td><strong>AI Review</strong></td><td>उन विक्रेताओं के लिए एक vendor onboarding स्थिति जिनकी सेवाएं AI का उपयोग करती हैं, समीक्षा के दौरान अलग से ट्रैक की जाती हैं</td></tr>
        <tr><td><strong>Assessment</strong></td><td>एकीकृत प्रश्नावली का उपयोग करके एक समय-बिंदु अनुपालन मूल्यांकन</td></tr>
        <tr><td><strong>CIS Controls</strong></td><td>Center for Internet Security Controls &mdash; सुरक्षा सर्वोत्तम प्रथाओं का एक प्राथमिकता सेट</td></tr>
        <tr><td><strong>CMMC</strong></td><td>Cybersecurity Maturity Model Certification &mdash; US Department of Defense ठेकेदारों के लिए आवश्यक</td></tr>
        <tr><td><strong>Conformity Status</strong></td><td>क्या एक आवश्यकता Conforming, Partial, Non-Conforming, Not Applicable, या Not Assessed है</td></tr>
        <tr><td><strong>Control</strong></td><td>अनुपालन आवश्यकताओं को पूरा करने के लिए लागू एक विशिष्ट सुरक्षा उपाय</td></tr>
        <tr><td><strong>Crosswalk</strong></td><td>दो फ्रेमवर्क के बीच एक मैपिंग जो दिखाती है कि कौन सी आवश्यकताएं ओवरलैप होती हैं</td></tr>
        <tr><td><strong>CSF</strong></td><td>NIST Cybersecurity Framework &mdash; एक व्यापक रूप से उपयोग किया जाने वाला साइबरसुरक्षा जोखिम प्रबंधन फ्रेमवर्क</td></tr>
        <tr><td><strong>Custom Field / Custom Data</strong></td><td>बिना किसी मानक विक्रेता कॉलम वाला एक संगठन-विशिष्ट ऑनबोर्डिंग फ़ील्ड; प्रति विक्रेता कैप्चर किया गया और विक्रेता के Custom Data टैब पर दिखाया गया, प्रति-भूमिका दृश्यता के साथ (देखें <a href="#custom-onboarding">कस्टम ऑनबोर्डिंग फ़ील्ड</a>)</td></tr>
        <tr><td><strong>Domain</strong></td><td>सुरक्षा प्रश्नों की एक श्रेणी (जैसे, Governance, Identity &amp; Access Management)</td></tr>
        <tr><td><strong>Evidence</strong></td><td>दस्तावेज़, स्क्रीनशॉट या फ़ाइलें जो अनुपालन दावे को साबित करती हैं</td></tr>
        <tr><td><strong>FAIR</strong></td><td>Factor Analysis of Information Risk &mdash; एक मात्रात्मक जोखिम विश्लेषण पद्धति</td></tr>
        <tr><td><strong>FairScore</strong></td><td>मूल्यांकन प्रतिक्रियाओं से गणना किया गया प्लेटफ़ॉर्म का समग्र परिपक्वता स्कोर</td></tr>
        <tr><td><strong>Finding</strong></td><td>ऑडिट के दौरान खोजी गई एक समस्या (nonconformity, observation, opportunity, या strength)</td></tr>
        <tr><td><strong>Framework</strong></td><td>SOC 2, ISO 27001, PCI DSS, आदि जैसा एक अनुपालन मानक</td></tr>
        <tr><td><strong>GRC</strong></td><td>Governance, Risk, and Compliance</td></tr>
        <tr><td><strong>Grip</strong></td><td>Grip Security &mdash; एक सेवा जो उपयोग में SaaS ऐप्स खोजती है; Shadow SaaS सूची फीड कर सकती है (देखें <a href="#shadow-saas-grip">Grip Shadow SaaS Integration</a>)</td></tr>
        <tr><td><strong>Hero</strong></td><td>HERO Security &mdash; एक वैकल्पिक Shadow SaaS खोज सेवा जो Shadow SaaS सूची फीड कर सकती है (Grip के साथ परस्पर अनन्य; देखें <a href="#shadow-saas-hero">Hero Shadow SaaS Integration</a>)</td></tr>
        <tr><td><strong>HIPAA</strong></td><td>Health Insurance Portability and Accountability Act &mdash; US स्वास्थ्य सेवा डेटा संरक्षण कानून</td></tr>
        <tr><td><strong>ISO 27001</strong></td><td>सूचना सुरक्षा प्रबंधन प्रणालियों के लिए अंतरराष्ट्रीय मानक</td></tr>
        <tr><td><strong>Maturity Rating</strong></td><td>1-4 स्कोर जो बताता है कि एक सुरक्षा अभ्यास कितना परिपक्व है (1=Ad Hoc, 4=Optimized)</td></tr>
        <tr><td><strong>NIST 800-171</strong></td><td>Controlled Unclassified Information (CUI) की सुरक्षा के लिए NIST दिशानिर्देश</td></tr>
        <tr><td><strong>PCI DSS</strong></td><td>Payment Card Industry Data Security Standard</td></tr>
        <tr><td><strong>PII</strong></td><td>Personally Identifiable Information (नाम, ईमेल, पते, आदि)</td></tr>
        <tr><td><strong>Procurement Onboarding</strong></td><td>पुष्टि (Yes/No) कि एक विक्रेता को आपकी खरीद प्रक्रिया के माध्यम से स्थापित किया गया है; एक वैध VID के साथ, विक्रेता को समीक्षा के लिए सबमिट करने से पहले आवश्यक है। (पहले के रिलीज़ से अपग्रेड किए गए इंस्टेंस पर "VSU Onboarded" लेबल किया गया।)</td></tr>
        <tr><td><strong>Requirement</strong></td><td>एक अनुपालन फ्रेमवर्क के भीतर एक विशिष्ट खंड या नियंत्रण उद्देश्य</td></tr>
        <tr><td><strong>SaaS</strong></td><td>Software as a Service &mdash; वेब पर एक्सेस किए गए क्लाउड एप्लिकेशन</td></tr>
        <tr><td><strong>Shadow SaaS</strong></td><td>संगठन में उपयोग किए जाने वाले SaaS ऐप्स जिन्हें कभी औपचारिक रूप से अनुमोदित या मूल्यांकन नहीं किया गया</td></tr>
        <tr><td><strong>SOC 2</strong></td><td>Service Organization Control Type 2 &mdash; सेवा संगठनों के लिए trust services मानदंड</td></tr>
        <tr><td><strong>SPII</strong></td><td>Sensitive PII (SSN, वित्तीय डेटा, स्वास्थ्य रिकॉर्ड)</td></tr>
        <tr><td><strong>SRS</strong></td><td>Security Risk Scorecard &mdash; एक विक्रेता के लिए प्लेटफ़ॉर्म की बाहरी सुरक्षा रेटिंग/ग्रेड</td></tr>
        <tr><td><strong>SSC (SecurityScorecard)</strong></td><td>एक तृतीय-पक्ष सुरक्षा अक्षर-ग्रेड (A&ndash;F) जो Grip कनेक्ट होने पर Grip-खोजे गए ऐप्स और विक्रेताओं के लिए दिखाया जाता है</td></tr>
        <tr><td><strong>Subprocessor</strong></td><td>एक विक्रेता का अपना downstream विक्रेता; आपके कई विक्रेताओं में साझा किया गया वही subprocessor आपूर्ति-श्रृंखला concentration को इंगित करता है (देखें <a href="#tprm-fourth-party">4th Party Risk</a>)</td></tr>
        <tr><td><strong>TPRM</strong></td><td>Third Party Risk Management</td></tr>
        <tr><td><strong>Unified Question</strong></td><td>एक एकल सुरक्षा प्रश्न जो एकाधिक फ्रेमवर्क में आवश्यकताओं से मैप होता है</td></tr>
        <tr><td><strong>VID</strong></td><td>Vendor ID &mdash; आपकी खरीद प्रणाली द्वारा एक विक्रेता को असाइन किया गया 4&ndash;8 अंकीय पहचानकर्ता</td></tr>
        <tr><td><strong>VSU</strong></td><td>खरीद/विक्रेता-सेटअप कार्य; "onboarded at VSU" का अर्थ है कि विक्रेता ने Procurement Onboarding पूरी कर ली है</td></tr>
        <tr><td><strong>Zscaler</strong></td><td>एक वेब-सुरक्षा सेवा जो वेबसाइट डोमेन ब्लॉक कर सकती है; एकीकृत ताकि Deny पर अनुचित ऐप्स ब्लॉक किए जा सकें (देखें <a href="#zscaler">Zscaler Blocking</a>)</td></tr>
    </table>
</div>


                </div><!-- /.doc-body -->

                <!-- Sticky right-side TOC (screen only) -->
                <nav class="doc-sidebar-toc" id="sidebarToc">
                    <h4>आरंभ करना</h4>
                    <a href="#overview">प्लेटफ़ॉर्म अवलोकन</a>
                    <a href="#navigation">साइडबार नेविगेट करना</a>
                    <a href="#roles">उपयोगकर्ता भूमिकाएं &amp; अनुमतियाँ</a>
                    <a href="#first-login">आपका पहला लॉगिन</a>
                    <a href="#whats-new">2.6.2 में क्या नया है</a>
                    <a href="#language">अपनी भाषा बदलना</a>
                    <a href="#question-types">Phone &amp; VAT प्रश्न प्रकार</a>

                    <h4>GRC — त्वरित प्रारंभ</h4>
                    <a href="#grc-overview">GRC क्या है?</a>
                    <a href="#grc-getting-started">आरंभ करना</a>
                    <a href="#grc-step1">चरण 1: मूल्यांकन बनाएं</a>
                    <a href="#grc-step2">चरण 2: प्रश्नों के उत्तर दें</a>
                    <a href="#grc-step3">चरण 3: साक्ष्य अपलोड करें</a>
                    <a href="#grc-step4">चरण 4: स्कोर देखें</a>
                    <a href="#grc-step5">चरण 5: रिपोर्ट बनाएं</a>

                    <h4>GRC — सुविधाएं</h4>
                    <a href="#grc-fairscore">CSF Maturity Score</a>
                    <a href="#grc-gaps">Gap Analysis</a>
                    <a href="#grc-frameworks">Frameworks</a>
                    <a href="#grc-controls">आंतरिक नियंत्रण</a>
                    <a href="#grc-crosswalk">Framework Crosswalk</a>
                    <a href="#grc-evidence">Evidence Library</a>
                    <a href="#grc-policies">Policy Management</a>
                    <a href="#grc-audits">Audits &amp; Findings</a>
                    <a href="#grc-risks">Risk Register</a>
                    <a href="#grc-monitors">Continuous Monitors</a>
                    <a href="#grc-tasks">Task Inbox</a>
                    <a href="#grc-dashboard">GRC Dashboard</a>

                    <h4>TPRM मॉड्यूल</h4>
                    <a href="#tprm-overview">TPRM क्या है?</a>
                    <a href="#tprm-add-vendor">विक्रेता जोड़ना</a>
                    <a href="#tprm-lifecycle">विक्रेता जीवनचक्र</a>
                    <a href="#assessment-respondent">मूल्यांकन प्रत्युत्तरदाता</a>
                    <a href="#assessment-stakeholder-copy">हितधारक को मूल्यांकन भेजें</a>
                    <a href="#tprm-assessments">विक्रेता मूल्यांकन</a>
                    <a href="#assessment-forms">मूल्यांकन फ़ॉर्म &amp; AI फ़िल</a>
                    <a href="#tprm-action-plan">Vendor Action Plan</a>
                    <a href="#alternate-stakeholders">वैकल्पिक हितधारक</a>
                    <a href="#tprm-srs">Security Risk Scorecard</a>
                    <a href="#tprm-fair">FAIR Analysis</a>
                    <a href="#tprm-fourth-party">4th Party Risk</a>
                    <a href="#shadow-saas-requests">शैडो SaaS अनुरोध</a>
                    <a href="#shadow-saas-privacy-alerts">शैडो SaaS गोपनीयता अलर्ट</a>
                    <a href="#tprm-shadow-saas">Shadow SaaS</a>

                    <h4>ऑनबोर्डिंग &amp; Procurement</h4>
                    <a href="#onboarding-workflow">विक्रेता ऑनबोर्डिंग</a>
                    <a href="#custom-onboarding">कस्टम ऑनबोर्डिंग फ़ील्ड</a>
                    <a href="#ai-review">AI Review</a>
                    <a href="#procurement-cyber-status">Procurement Cyber Status</a>
                    <a href="#shadow-saas-grip">Grip Shadow SaaS Integration</a>
                    <a href="#posture-management-role">Posture Management भूमिका (Grip)</a>
                    <a href="#shadow-saas-hero">Hero Shadow SaaS Integration</a>
                    <a href="#zscaler">Zscaler Blocking</a>
                    <a href="#breach-alerts">Breach / Cyber Alerts</a>

                    <h4>Admin Portal</h4>
                    <a href="#dashboard-modules">डैशबोर्ड मॉड्यूल</a>
                    <a href="#admin-general">सामान्य सेटिंग</a>
                    <a href="#admin-branding">Branding &amp; Theme</a>
                    <a href="#admin-super-admin">सुपर-एडमिन स्तर</a>
                    <a href="#admin-users">User Management</a>
                    <a href="#admin-acl-groups">ACL Groups</a>
                    <a href="#admin-templates">Assessment Templates</a>
                    <a href="#admin-risk-scoring">जोखिम स्कोरिंग &amp; परिपक्वता</a>
                    <a href="#workflow-rules">Workflow Rules</a>
                    <a href="#admin-ai-costs">AI उपयोग और लागत</a>
                    <a href="#admin-email">Email Configuration</a>
                    <a href="#admin-saml">SAML / SSO</a>
                    <a href="#admin-ai">AI Integration</a>
                    <a href="#admin-backup">बड़े डेटाबेस बैकअप</a>
                    <a href="#admin-updates">प्लेटफ़ॉर्म अपडेट करना</a>

                    <h4>सहायता &amp; संदर्भ</h4>
                    <a href="#faq">अक्सर पूछे जाने वाले प्रश्न</a>
                    <a href="#troubleshooting">Troubleshooting</a>
                    <a href="#glossary">शब्दावली</a>
                </nav>

