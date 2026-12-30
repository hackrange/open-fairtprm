<?php
/**
 * The services the fourth-party DNS check knows, and the public DNS records that show their use.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * One entry per service: name, domain, category, then
 *   also => other domains and names the same company or product is listed under (used to find it, never to detect it)
 *   host => a hostname, mail server or name server of the vendor points to one of these domains (in use)
 *   spf  => the vendor allows this service to send its mail
 *   txt  => the vendor published this service's verification record (set up at some time)
 *   dmarc => the vendor sends its mail reports there
 *   weak => these records alone say little: shown with low confidence
 * A rule belongs here only when the record names one service. google-site-verification, for example, does not.
 */
class FourthPartyCatalog
{
    const SERVICES = [
        // Cloud, hosting and content delivery
        'aws' => ['Amazon Web Services', 'aws.amazon.com', 'cloud', 'also' => ['amazon.com', 'amazon web services', 'aws', 'amazon'], 'host' => ['amazonaws.com', 'cloudfront.net', 'awsglobalaccelerator.com', 'awsapps.com', 'awsdns.com'], 'spf' => ['amazonses.com'], 'txt' => ['amazonses']],
        'azure' => ['Microsoft Azure', 'azure.microsoft.com', 'cloud', 'also' => ['microsoft.com', 'microsoft azure', 'azure', 'microsoft', 'microsoft corporation'], 'host' => ['azurewebsites.net', 'azurefd.net', 'azureedge.net', 'cloudapp.azure.com', 'cloudapp.net', 'trafficmanager.net', 'azure-api.net', 'blob.core.windows.net', 'azure-dns.com', 'azure-dns.net', 'azurestaticapps.net', 'msappproxy.net']],
        'google-cloud' => ['Google Cloud', 'cloud.google.com', 'cloud', 'also' => ['google.com', 'google cloud', 'google cloud platform', 'gcp', 'google'], 'host' => ['googledomains.com', 'c.storage.googleapis.com', 'appspot.com', 'run.app']],
        'firebase' => ['Google Firebase', 'firebase.google.com', 'cloud', 'also' => ['google.com', 'firebase', 'google'], 'host' => ['firebaseapp.com', 'web.app'], 'spf' => ['firebasemail.com'], 'txt' => ['firebase']],
        'cloudflare' => ['Cloudflare', 'cloudflare.com', 'cdn', 'host' => ['cdn.cloudflare.net', 'ns.cloudflare.com', 'pages.dev', 'cloudflare-dns.com'], 'txt' => ['cloudflare_dashboard_sso'], 'dmarc' => ['cloudflare.net']],
        'akamai' => ['Akamai', 'akamai.com', 'cdn', 'also' => ['akamai technologies'], 'host' => ['edgekey.net', 'edgesuite.net', 'akamaiedge.net', 'akadns.net', 'akamaized.net', 'akam.net']],
        'fastly' => ['Fastly', 'fastly.com', 'cdn', 'host' => ['fastly.net', 'fastlylb.net'], 'txt' => ['fastly-domain-delegation*']],
        'imperva' => ['Imperva', 'imperva.com', 'cdn', 'also' => ['incapsula.com', 'incapsula'], 'host' => ['impervadns.net', 'incapdns.net']],
        'f5-cloud' => ['F5 Distributed Cloud', 'f5.com', 'cdn', 'also' => ['f5', 'f5 networks'], 'host' => ['ves.io']],
        'vercel' => ['Vercel', 'vercel.com', 'cloud', 'host' => ['vercel-dns.com', 'vercel.app', 'vercel-dns-013.com', 'vercel-dns-016.com', 'vercel-dns-017.com'], 'txt' => ['vercel-domain-verification*']],
        'netlify' => ['Netlify', 'netlify.com', 'cloud', 'host' => ['netlify.app', 'netlify.com', 'netlifyglobalcdn.com']],
        'heroku' => ['Heroku', 'heroku.com', 'cloud', 'host' => ['herokudns.com', 'herokuapp.com', 'herokussl.com']],
        'aptible' => ['Aptible', 'aptible.com', 'cloud', 'host' => ['aptible.in']],
        'github' => ['GitHub', 'github.com', 'development', 'host' => ['github.io'], 'txt' => ['github-verification', 'github-domain-verification']],
        'wpengine' => ['WP Engine', 'wpengine.com', 'website', 'host' => ['wpengine.com', 'wpenginepowered.com', 'wpeproxy.com']],
        'pantheon' => ['Pantheon', 'pantheon.io', 'website', 'host' => ['pantheonsite.io', 'pantheon.io']],
        'webflow' => ['Webflow', 'webflow.com', 'website', 'host' => ['webflow.com', 'webflow.io']],
        'godaddy' => ['GoDaddy', 'godaddy.com', 'cloud', 'also' => ['secureserver.net'], 'host' => ['domaincontrol.com', 'secureserver.net'], 'spf' => ['secureserver.net']],
        'ns1' => ['NS1', 'ns1.com', 'dns', 'also' => ['ibm ns1 connect', 'nsone'], 'host' => ['nsone.net']],
        'ultradns' => ['Vercara UltraDNS', 'vercara.com', 'dns', 'also' => ['ultradns.com', 'ultradns', 'vercara'], 'host' => ['ultradns.org', 'ultradns.net', 'ultradns.com', 'ultradns.biz']],
        'rackspace' => ['Rackspace', 'rackspace.com', 'cloud', 'also' => ['rackspace technology'], 'host' => ['emailsrvr.com', 'raxcdn.com'], 'spf' => ['emailsrvr.com']],

        // Mail, office and identity
        // manage.microsoft.com is one of the usual Microsoft 365 records; it does not show that Intune is used.
        'microsoft-365' => ['Microsoft 365', 'microsoft.com', 'productivity', 'also' => ['office.com', 'microsoft 365', 'office 365', 'microsoft', 'microsoft corporation'], 'host' => ['manage.microsoft.com', 'mail.protection.outlook.com', 'outlook.com', 'mx.microsoft', 'mail.microsoft', 'onmicrosoft.com', 'lync.com'], 'spf' => ['outlook.com'], 'txt' => ['ms']],
        'google-workspace' => ['Google Workspace', 'workspace.google.com', 'productivity', 'also' => ['google.com', 'g suite', 'google'], 'host' => ['aspmx.l.google.com', 'l.google.com', 'smtp.google.com', 'googlemail.com', 'ghs.google.com'], 'spf' => ['google.com'], 'txt' => ['google-gws-recovery-domain-verification']],
        'proofpoint' => ['Proofpoint', 'proofpoint.com', 'email security', 'host' => ['pphosted.com', 'ppe-hosted.com'], 'spf' => ['pphosted.com', 'ppe-hosted.com'], 'dmarc' => ['proofpoint.com']],
        'mimecast' => ['Mimecast', 'mimecast.com', 'email security', 'host' => ['mimecast.com', 'mimecast.co.za'], 'spf' => ['mimecast.com'], 'dmarc' => ['dmarcanalyzer.com']],
        'cisco' => ['Cisco', 'cisco.com', 'security', 'also' => ['cisco systems', 'webex', 'webex.com'], 'host' => ['iphmx.com', 'webex.com'], 'spf' => ['iphmx.com'], 'txt' => ['cisco-ci-domain-verification', 'ciscocidomainverification', 'webexdomainverification']],
        'duo' => ['Duo Security', 'duo.com', 'identity', 'also' => ['cisco.com', 'duo', 'cisco', 'cisco systems'], 'host' => ['duosecurity.com'], 'txt' => ['duo_sso_verification']],
        'barracuda' => ['Barracuda', 'barracuda.com', 'email security', 'also' => ['barracuda networks'], 'host' => ['barracudanetworks.com'], 'spf' => ['barracudanetworks.com']],
        'sophos' => ['Sophos', 'sophos.com', 'security', 'host' => ['hydra.sophos.com'], 'txt' => ['sophos-domain-verification']],
        'valimail' => ['Valimail', 'valimail.com', 'email security', 'spf' => ['vali.email'], 'dmarc' => ['vali.email']],
        'agari' => ['Agari (Fortra)', 'agari.com', 'email security', 'also' => ['fortra.com', 'agari', 'fortra'], 'spf' => ['agari.com', 'agari-dns.net'], 'dmarc' => ['agari.com']],
        'red-sift' => ['Red Sift OnDMARC', 'redsift.com', 'email security', 'also' => ['ondmarc.com', 'red sift', 'ondmarc'], 'spf' => ['ondmarc.com'], 'dmarc' => ['ondmarc.com']],
        'dmarcian' => ['dmarcian', 'dmarcian.com', 'email security', 'dmarc' => ['dmarcian.com', 'dmarcian.eu']],
        'easydmarc' => ['EasyDMARC', 'easydmarc.com', 'email security', 'spf' => ['easydmarc.pro'], 'dmarc' => ['easydmarc.us', 'easydmarc.com', 'easydmarc.eu']],
        'exclaimer' => ['Exclaimer', 'exclaimer.com', 'email security', 'spf' => ['exclaimer.net']],
        'okta' => ['Okta', 'okta.com', 'identity', 'host' => ['okta.com', 'oktapreview.com', 'okta-emea.com', 'customdomains.okta.com']],
        'auth0' => ['Auth0', 'auth0.com', 'identity', 'also' => ['auth0'], 'host' => ['auth0.com', 'auth0app.com', 'edge.tenants.auth0.com']],
        '1password' => ['1Password', '1password.com', 'identity', 'also' => ['agilebits'], 'txt' => ['1password-site-verification']],
        'jamf' => ['Jamf', 'jamf.com', 'device management', 'txt' => ['jamf-site-verification']],
        'omnissa' => ['Omnissa Workspace ONE', 'omnissa.com', 'device management', 'also' => ['air-watch.com', 'awmdm.com', 'workspace one', 'airwatch', 'omnissa'], 'host' => ['awmdm.com'], 'txt' => ['omnissa-connect-*']],
        'citrix-endpoint' => ['Citrix Endpoint Management', 'citrix.com', 'device management', 'also' => ['citrix endpoint management', 'xenmobile', 'citrix', 'citrix systems', 'cloud software group'], 'host' => ['xm.cloud.com', 'xm.citrix.com', 'cem.cloud.us'], 'txt' => ['citrix.mobile.ads.otp']],
        'citrix' => ['Citrix Cloud', 'citrix.com', 'remote access', 'also' => ['citrix', 'citrix systems', 'citrix cloud', 'cloud software group'], 'host' => ['cloud.com', 'citrixdata.com', 'netscalergateway.net'], 'weak' => ['citrix-verification-code']],
        'parallels' => ['Parallels', 'parallels.com', 'remote access', 'also' => ['alludo', 'corel'], 'txt' => ['parallels-domain-verification']],
        'teamviewer' => ['TeamViewer', 'teamviewer.com', 'remote access', 'txt' => ['teamviewer-sso-verification']],
        'goto' => ['GoTo (LogMeIn)', 'goto.com', 'remote access', 'also' => ['logmein.com', 'logmein', 'goto'], 'txt' => ['logmein-verification-code']],

        // Security and compliance
        'knowbe4' => ['KnowBe4', 'knowbe4.com', 'security', 'spf' => ['knowbe4.com'], 'txt' => ['knowbe4-site-verification']],
        'wiz' => ['Wiz', 'wiz.io', 'security', 'txt' => ['wiz-domain-verification']],
        'palo-alto' => ['Palo Alto Networks', 'paloaltonetworks.com', 'security', 'txt' => ['paloaltonetworks-site-verification']],
        'hackerone' => ['HackerOne', 'hackerone.com', 'security', 'txt' => ['h1-domain-verification']],
        'bugcrowd' => ['Bugcrowd', 'bugcrowd.com', 'security', 'txt' => ['bugcrowd-verification']],
        'detectify' => ['Detectify', 'detectify.com', 'security', 'txt' => ['detectify-verification']],
        'safebreach' => ['SafeBreach', 'safebreach.com', 'security', 'txt' => ['safebreach-domain-verification']],
        'infoblox' => ['Infoblox', 'infoblox.com', 'security', 'txt' => ['infoblox-domain-mastery']],
        'onetrust' => ['OneTrust', 'onetrust.com', 'compliance', 'txt' => ['onetrust-domain-verification']],
        'vanta' => ['Vanta', 'vanta.com', 'compliance', 'host' => ['vantatrust.com', 'vantatrust.eu']],
        'safebase' => ['SafeBase', 'safebase.io', 'compliance', 'also' => ['drata.com'], 'host' => ['safebase.io']],
        'hashicorp' => ['HashiCorp', 'hashicorp.com', 'development', 'txt' => ['hcp-domain-verification']],

        // Customer support and communication
        'zendesk' => ['Zendesk', 'zendesk.com', 'support', 'host' => ['zendesk.com', 'zendeskgarden.com'], 'spf' => ['zendesk.com']],
        'intercom' => ['Intercom', 'intercom.com', 'support', 'also' => ['intercom.io'], 'host' => ['intercom.io', 'intercom.help', 'intercom-mail.com', 'custom-domains.intercom.help']],
        'freshworks' => ['Freshworks', 'freshworks.com', 'support', 'also' => ['freshdesk.com', 'freshservice.com', 'freshdesk', 'freshservice'], 'host' => ['freshdesk.com', 'freshservice.com', 'freshemail.io'], 'spf' => ['freshdesk.com', 'freshemail.io', 'freshservice.com']],
        'servicenow' => ['ServiceNow', 'servicenow.com', 'support', 'also' => ['service-now.com'], 'host' => ['service-now.com', 'servicenow.com'], 'spf' => ['service-now.com']],
        'drift' => ['Drift (Salesloft)', 'drift.com', 'marketing', 'also' => ['salesloft.com', 'drift', 'salesloft'], 'txt' => ['drift-domain-verification']],
        'readme' => ['ReadMe', 'readme.com', 'support', 'also' => ['readme.io'], 'host' => ['readmessl.com', 'readme.io']],
        'discourse' => ['Discourse', 'discourse.org', 'community', 'also' => ['civilized discourse construction kit'], 'host' => ['hosted-by-discourse.com', 'discourse.org']],
        'insided' => ['Gainsight', 'gainsight.com', 'community', 'also' => ['insided.com', 'insided'], 'host' => ['insided.com']],
        'khoros' => ['Khoros', 'khoros.com', 'community', 'also' => ['lithium.com', 'lithium'], 'host' => ['lithium.com']],
        'uservoice' => ['UserVoice', 'uservoice.com', 'support', 'host' => ['uservoice.com']],
        'aha' => ['Aha!', 'aha.io', 'development', 'also' => ['aha labs', 'aha'], 'host' => ['aha.io']],
        'statuspage' => ['Atlassian Statuspage', 'statuspage.io', 'monitoring', 'also' => ['atlassian.com', 'statuspage', 'atlassian'], 'host' => ['stspg-customer.com', 'statuspage.io'], 'spf' => ['stspg-customer.com'], 'txt' => ['status-page-domain-verification']],
        'incident-io' => ['incident.io', 'incident.io', 'monitoring', 'also' => ['pineapple technology'], 'host' => ['incident.io', 'statuspage.incident.io']],
        'uptimerobot' => ['UptimeRobot', 'uptimerobot.com', 'monitoring', 'host' => ['uptimerobot.com']],

        // Collaboration and development
        'atlassian' => ['Atlassian', 'atlassian.com', 'development', 'also' => ['jira', 'confluence', 'atlassian software sys'], 'host' => ['atlassian.net', 'atlassian.com'], 'spf' => ['atlassian.net'], 'txt' => ['atlassian-domain-verification', 'atlassian-sending-domain-verification']],
        'docker' => ['Docker', 'docker.com', 'development', 'txt' => ['docker-verification']],
        'jetbrains' => ['JetBrains', 'jetbrains.com', 'development', 'txt' => ['jetbrains-domain-verification']],
        'postman' => ['Postman', 'postman.com', 'development', 'txt' => ['postman-domain-verification']],
        'browserstack' => ['BrowserStack', 'browserstack.com', 'development', 'txt' => ['browserstack-domain-verification']],
        'launchdarkly' => ['LaunchDarkly', 'launchdarkly.com', 'development', 'also' => ['catamorphic'], 'txt' => ['launchdarkly-domain-verification']],
        'mongodb' => ['MongoDB', 'mongodb.com', 'data', 'txt' => ['mongodb-site-verification']],
        'snowflake' => ['Snowflake', 'snowflake.com', 'data', 'host' => ['snowflakecomputing.com'], 'txt' => ['snowflake-verification']],
        'dynatrace' => ['Dynatrace', 'dynatrace.com', 'monitoring', 'txt' => ['dynatrace-site-verification']],
        'new-relic' => ['New Relic', 'newrelic.com', 'monitoring', 'txt' => ['new-relic-domain-verification']],
        'miro' => ['Miro', 'miro.com', 'collaboration', 'also' => ['realtimeboard'], 'txt' => ['miro-verification']],
        'figma' => ['Figma', 'figma.com', 'collaboration', 'txt' => ['figma-domain-verification']],
        'canva' => ['Canva', 'canva.com', 'collaboration', 'txt' => ['canva-site-verification']],
        'notion' => ['Notion', 'notion.so', 'collaboration', 'also' => ['notion.com', 'notion labs'], 'txt' => ['notion-domain-verification']],
        'airtable' => ['Airtable', 'airtable.com', 'collaboration', 'also' => ['formagrid'], 'txt' => ['airtable-verification']],
        'smartsheet' => ['Smartsheet', 'smartsheet.com', 'collaboration', 'txt' => ['smartsheet-site-validation']],
        'monday' => ['monday.com', 'monday.com', 'collaboration', 'also' => ['monday'], 'txt' => ['monday-com-verification']],
        'wrike' => ['Wrike', 'wrike.com', 'collaboration', 'txt' => ['wrike-verification']],
        'linear' => ['Linear', 'linear.app', 'development', 'also' => ['linear orbit'], 'txt' => ['linear-domain-verification']],
        'slack' => ['Slack', 'slack.com', 'collaboration', 'also' => ['slack technologies'], 'txt' => ['slack-domain-verification']],
        'zoom' => ['Zoom', 'zoom.us', 'collaboration', 'also' => ['zoom.com', 'zoom video communications', 'zoom communications'], 'host' => ['zoom.us'], 'txt' => ['zoom-domain-verification', 'zoom_verify*']],
        'loom' => ['Loom', 'loom.com', 'collaboration', 'txt' => ['loom-site-verification', 'loom-verification']],
        'box' => ['Box', 'box.com', 'file sharing', 'txt' => ['box-domain-verification']],
        'dropbox' => ['Dropbox', 'dropbox.com', 'file sharing', 'host' => ['dropbox-dns.com'], 'txt' => ['dropbox-domain-verification']],
        'zapier' => ['Zapier', 'zapier.com', 'integration', 'txt' => ['zapier-domain-verification-challenge']],
        'openai' => ['OpenAI', 'openai.com', 'ai', 'txt' => ['openai-domain-verification']],
        'anthropic' => ['Anthropic', 'anthropic.com', 'ai', 'txt' => ['anthropic-domain-verification*', 'anthropic-directory-verification']],
        'cursor' => ['Cursor', 'cursor.com', 'ai', 'txt' => ['cursor-domain-verification*']],
        'perplexity' => ['Perplexity', 'perplexity.ai', 'ai', 'txt' => ['perplexity-ai-domain-verification*']],
        'tailscale' => ['Tailscale', 'tailscale.com', 'security', 'txt' => ['tailscale-*']],
        'elevenlabs' => ['ElevenLabs', 'elevenlabs.io', 'ai', 'also' => ['eleven labs'], 'txt' => ['elevenlabs']],
        'windsurf' => ['Windsurf', 'windsurf.com', 'ai', 'also' => ['codeium.com', 'codeium', 'exafunction'], 'txt' => ['windsurf-verification']],
        'lovable' => ['Lovable', 'lovable.dev', 'ai', 'txt' => ['lovable_verification']],

        // Sales, marketing and customer messages
        'salesforce' => ['Salesforce', 'salesforce.com', 'crm', 'also' => ['pardot.com', 'exacttarget.com', 'pardot', 'exacttarget'], 'host' => ['salesforce.com', 'siteforce.com', 'force.com', 'my.site.com', 'pardot.com', 'sfmc-marketing.com', 'exacttarget.com'], 'spf' => ['salesforce.com', 'pardot.com', 'exacttarget.com'], 'txt' => ['sfmc-*']],
        'hubspot' => ['HubSpot', 'hubspot.com', 'crm', 'host' => ['hubspot.net', 'hubspotemail.net', 'hscoscdn-eu1.net', 'hscoscdn-na2.net', 'hs-sites.com'], 'spf' => ['hubspotemail.net', 'hubspot.com'], 'txt' => ['hubspot-developer-verification', 'hubspot-domain-verification']],
        'marketo' => ['Adobe Marketo Engage', 'marketo.com', 'marketing', 'also' => ['adobe.com', 'marketo', 'adobe'], 'host' => ['mktoweb.com', 'marketo.com', 'mktossl.com', 'mktdns.com'], 'spf' => ['mktomail.com']],
        'adobe' => ['Adobe', 'adobe.com', 'marketing', 'also' => ['adobe systems'], 'host' => ['adobeaemcloud.com', 'adobecqms.net', 'omtrdc.net'], 'txt' => ['adobe-idp-site-verification', 'adobe-sign-verification', 'adobe-aem-verification']],
        'eloqua' => ['Oracle Eloqua', 'eloqua.com', 'marketing', 'also' => ['oracle.com', 'eloqua', 'oracle', 'oracle america'], 'host' => ['eloqua.com', 'en25.com'], 'spf' => ['eloqua.com']],
        'sendgrid' => ['SendGrid', 'sendgrid.com', 'email delivery', 'also' => ['twilio.com', 'twilio sendgrid', 'twilio'], 'host' => ['sendgrid.net'], 'spf' => ['sendgrid.net']],
        'twilio' => ['Twilio', 'twilio.com', 'communications', 'txt' => ['twilio-domain-verification']],
        'segment' => ['Segment', 'segment.com', 'analytics', 'also' => ['twilio.com', 'segment io', 'twilio segment', 'twilio'], 'txt' => ['segment-site-verification']],
        'mailchimp' => ['Mailchimp', 'mailchimp.com', 'email delivery', 'also' => ['intuit.com', 'mandrill', 'rocket science group'], 'host' => ['mcsv.net', 'mandrillapp.com', 'mailchimp.com'], 'spf' => ['mcsv.net', 'mandrillapp.com'], 'txt' => ['mandrill_verify*']],
        'mailgun' => ['Mailgun', 'mailgun.com', 'email delivery', 'also' => ['sinch.com', 'mailgun technologies'], 'host' => ['mailgun.org'], 'spf' => ['mailgun.org'], 'txt' => ['mgverify']],
        'postmark' => ['Postmark', 'postmarkapp.com', 'email delivery', 'also' => ['activecampaign.com', 'activecampaign'], 'host' => ['mtasv.net'], 'spf' => ['mtasv.net']],
        'sparkpost' => ['SparkPost (Bird)', 'sparkpost.com', 'email delivery', 'also' => ['sparkpost', 'bird.com', 'messagebird', 'messagebird usa', 'message systems'], 'host' => ['sparkpostmail.com'], 'spf' => ['sparkpostmail.com']],
        'brevo' => ['Brevo', 'brevo.com', 'email delivery', 'also' => ['sendinblue.com', 'sendinblue'], 'host' => ['sendinblue.com', 'brevo.com'], 'spf' => ['sendinblue.com', 'brevo.com'], 'txt' => ['brevo-code', 'sendinblue-code']],
        'klaviyo' => ['Klaviyo', 'klaviyo.com', 'marketing', 'host' => ['klaviyomail.com', 'klaviyodns.com'], 'txt' => ['klaviyo-site-verification']],
        'constant-contact' => ['Constant Contact', 'constantcontact.com', 'marketing', 'host' => ['ccsend.com']],
        'campaign-monitor' => ['Campaign Monitor', 'campaignmonitor.com', 'marketing', 'also' => ['createsend.com', 'marigold'], 'host' => ['createsend.com', 'cmail19.com'], 'spf' => ['createsend.com']],
        'act-on' => ['Act-On', 'act-on.com', 'marketing', 'also' => ['act on software'], 'host' => ['actonsoftware.com', 'actonservice.com', 'act-on.net'], 'spf' => ['act-on.net', 'actonsoftware.com']],
        'outreach' => ['Outreach', 'outreach.io', 'sales', 'also' => ['outreach corporation'], 'host' => ['outrch.com', 'outreach.io']],
        'unbounce' => ['Unbounce', 'unbounce.com', 'marketing', 'host' => ['unbouncepages.com']],
        'pendo' => ['Pendo', 'pendo.io', 'analytics', 'txt' => ['pendo-domain-verification']],
        'mixpanel' => ['Mixpanel', 'mixpanel.com', 'analytics', 'txt' => ['mixpanel-domain-verify']],
        'liveramp' => ['LiveRamp', 'liveramp.com', 'marketing', 'txt' => ['liveramp-site-verification']],
        'reachdesk' => ['Reachdesk', 'reachdesk.com', 'marketing', 'txt' => ['reachdesk-verification']],
        'qualtrics' => ['Qualtrics', 'qualtrics.com', 'surveys', 'host' => ['qualtrics.com'], 'spf' => ['qualtrics.com']],
        'on24' => ['ON24', 'on24.com', 'events', 'host' => ['on24.com']],
        'swoogo' => ['Swoogo', 'swoogo.com', 'events', 'host' => ['swoogo.com', 'swoogo.net']],
        'goldcast' => ['Goldcast', 'goldcast.io', 'events', 'host' => ['goldcast.io']],
        'rainfocus' => ['RainFocus', 'rainfocus.com', 'events', 'host' => ['rainfocus.com']],
        'shopify' => ['Shopify', 'shopify.com', 'e-commerce', 'host' => ['myshopify.com', 'shops.myshopify.com'], 'txt' => ['shopify-verification-code']],
        'zoho' => ['Zoho', 'zoho.com', 'crm', 'also' => ['zohocorp.com', 'zoho corporation'], 'host' => ['zoho.com', 'zohohost.com', 'zohodesk.com', 'zoho.eu', 'zcsend.net'], 'spf' => ['zoho.com', 'zcsend.net', 'zohomail.com'], 'txt' => ['zoho-verification']],
        'manageengine' => ['ManageEngine', 'manageengine.com', 'support', 'also' => ['zoho.com', 'zoho', 'zoho corporation'], 'host' => ['manageengine.com', 'sdpondemand.manageengine.com']],
        'google-apigee' => ['Google Apigee', 'apigee.com', 'development', 'also' => ['google.com', 'cloud.google.com', 'apigee', 'google'], 'host' => ['apigee.net']],

        // People, learning, finance and documents
        'docusign' => ['Docusign', 'docusign.com', 'documents', 'host' => ['docusign.net'], 'spf' => ['docusign.net'], 'txt' => ['docusign']],
        'autodesk' => ['Autodesk', 'autodesk.com', 'design', 'txt' => ['autodesk-domain-verification']],
        'foxit' => ['Foxit', 'foxit.com', 'documents', 'also' => ['foxit software'], 'txt' => ['foxit-domain-verification']],
        'stripe' => ['Stripe', 'stripe.com', 'payments', 'host' => ['stripecdn.com', 'hosted-checkout.stripecdn.com'], 'spf' => ['stripe.com'], 'txt' => ['stripe-verification']],
        'netsuite' => ['Oracle NetSuite', 'netsuite.com', 'finance', 'also' => ['oracle.com', 'netsuite', 'oracle', 'oracle america'], 'host' => ['netsuite.com'], 'spf' => ['netsuite.com']],
        'sage-intacct' => ['Sage Intacct', 'sageintacct.com', 'finance', 'also' => ['sage.com', 'intacct.com', 'intacct', 'sage'], 'spf' => ['intacct.com'], 'txt' => ['intacct-esk']],
        'greenhouse' => ['Greenhouse', 'greenhouse.io', 'hr', 'also' => ['greenhouse software'], 'host' => ['greenhouse.io'], 'spf' => ['greenhouse.io', 'greenhouse-mail.io']],
        'successfactors' => ['SAP SuccessFactors', 'successfactors.com', 'hr', 'also' => ['sap.com', 'successfactors', 'sap', 'sap america'], 'host' => ['jobs2web.com', 'successfactors.com', 'successfactors.eu'], 'spf' => ['successfactors.com'], 'txt' => ['successfactors-site-verification']],
        'phenom' => ['Phenom', 'phenom.com', 'hr', 'also' => ['phenom people'], 'host' => ['phenompeople.net', 'phenompeople.com']],
        'teamtailor' => ['Teamtailor', 'teamtailor.com', 'hr', 'host' => ['teamtailor.com']],
        'rippling' => ['Rippling', 'rippling.com', 'hr', 'also' => ['people center'], 'txt' => ['rippling-domain-verification']],
        'skilljar' => ['Skilljar', 'skilljar.com', 'learning', 'host' => ['skilljarapp.com', 'skilljar.com']],
        'docebo' => ['Docebo', 'docebo.com', 'learning', 'host' => ['docebosaas.com']],
        'talentlms' => ['TalentLMS', 'talentlms.com', 'learning', 'also' => ['epignosis'], 'host' => ['talentlms.com']],
        'q4' => ['Q4 Inc.', 'q4inc.com', 'website', 'also' => ['q4'], 'host' => ['q4web.com']],
    ];

    /** Hostnames under a vendor's domain that companies often hand to a service. */
    const LABELS = ['academy', 'api', 'auth', 'autodiscover', 'benefits', 'blog', 'careers', 'chat', 'click', 'community', 'connect', 'dev',
        'developer', 'developers', 'docs', 'em', 'email', 'enterpriseenrollment', 'events', 'feedback', 'get', 'go', 'help', 'helpdesk', 'hr', 'id',
        'ideas', 'info', 'investors', 'jobs', 'kb', 'knowledge', 'learn', 'learning', 'links', 'login', 'mail', 'marketing', 'meet', 'okta', 'pages',
        'partner', 'partners', 'portal', 'resources', 'security', 'service', 'servicedesk', 'shop', 'sso', 'status', 'store', 'success', 'support',
        'survey', 'surveys', 'training', 'trust', 'trustcenter', 'try', 'webinar', 'webinars', 'www', 'www2'];

    /** Names of mail signing keys that the services themselves choose. */
    const SELECTORS = ['cm', 'ctct1', 'fd', 'hs1', 'intercom', 'k1', 'k2', 'k3', 'kl', 'mandrill', 'mimecast', 'mte1', 'pm', 's1', 'scph0118',
        'selector1', 'sm', 'zendesk1'];

    /** Changes when the rules change, so that findings of new rules are not taken for news about a vendor. */
    public static function version(): string
    {
        static $v = null;
        return $v ??= substr(hash('sha256', json_encode([self::SERVICES, self::LABELS, self::SELECTORS])), 0, 12);
    }
}
