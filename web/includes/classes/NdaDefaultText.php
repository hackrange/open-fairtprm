<?php
/**
 * NdaDefaultText - a starting text for a mutual NDA between two companies, as a Word file with the fields in place.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * It is loaded as a draft only. Counsel of the company reads and changes it before Legal publishes it: which law
 * applies, how long the duties last and what is right for the business are decisions for them.
 */
class NdaDefaultText
{
    const NAME = 'Mutual NDA';
    const PURPOSES = ['Evaluating a possible purchase of products or services', 'Evaluating a possible business relationship', 'Reviewing security and compliance information'];

    /** [heading, paragraphs] */
    private const TEXT = [
        ['Purpose', ['The parties wish to share information with each other for this purpose: {{purpose}} (the "Purpose").']],
        ['Confidential Information', [
            '"Confidential Information" means information that one party (the "Discloser") gives the other (the "Recipient") for the Purpose, in any form, that is marked as confidential or that a reasonable person would understand to be confidential from its nature or the way it was shared.',
            'It does not include information that the Recipient can show (a) is or becomes public without a breach of this Agreement, (b) it knew before without a duty of confidence, (c) it received from someone who was free to share it, or (d) it developed without using the Discloser\'s information.']],
        ['Use and protection', [
            'The Recipient will use Confidential Information only for the Purpose, protect it with at least the care it gives its own confidential information and no less than reasonable care, and not disclose it except as this Agreement allows.',
            'The Recipient may share it with its employees, affiliates, contractors and professional advisers who need it for the Purpose and are bound by duties of confidence at least as protective as these. The Recipient is responsible for what they do with it.']],
        ['Disclosure required by law', [
            'If the law or a court requires disclosure, the Recipient will, where the law allows, tell the Discloser promptly so that it can object, and will disclose only what is required.',
            'Nothing in this Agreement prevents anyone from reporting a possible violation of law to a government agency or from taking part in its investigation.']],
        ['Term', [
            'This Agreement starts on {{effective_date}} and covers information shared during the following two years. Either party may end it earlier with thirty days\' written notice.',
            'The duties in this Agreement last for three years after each disclosure. For trade secrets they last as long as the information remains a trade secret under applicable law.']],
        ['Return or destruction', ['On written request the Recipient will return or destroy the Confidential Information. It may keep copies that the law or its regular backup and record-keeping practices require, and this Agreement continues to apply to them.']],
        ['No other rights', ['Each party keeps ownership of its information. No license is granted beyond the Purpose, the information is provided as it is, and neither party has to enter into any further agreement.']],
        ['Remedies', ['A breach may cause harm that money cannot repair. Either party may ask a court for an order to stop a breach, in addition to any other remedy.']],
        ['General', [
            'This is the entire agreement of the parties about its subject. Names and addresses filled in above only identify the parties and add no terms. A change or waiver must be in writing and signed. Neither party may assign this Agreement without the other\'s consent, except to a successor to the whole of its business. If a part cannot be enforced, the rest remains in effect.',
            'The parties may sign electronically and in counterparts.']],
    ];

    public static function docx(): string
    {
        $b = self::p('MUTUAL NONDISCLOSURE AGREEMENT', '<w:jc w:val="center"/><w:spacing w:after="240"/>', '<w:b/><w:sz w:val="28"/>')
            . self::p('This Mutual Nondisclosure Agreement (this "Agreement") is made as of {{effective_date}} between {{our_company}} and {{their_company}}, whose address is {{their_address}}.');
        foreach (self::TEXT as $i => [$head, $paras]) {
            $b .= self::p(($i + 1) . '. ' . $head, '<w:keepNext/><w:spacing w:before="200" w:after="80"/>', '<w:b/>');
            foreach ($paras as $t) $b .= self::p($t);
        }
        foreach ([['{{our_company}}', 'companySigner'], ['{{their_company}}', 'counterpartySigner']] as [$who, $side]) {
            $b .= self::p($who, '<w:keepNext/><w:spacing w:before="360" w:after="240"/>', '<w:b/>');
            foreach (['Signature', 'Name', 'Title', 'Date'] as $k) $b .= self::p("$k: [{$side}{$k}_1]", '<w:keepNext/><w:spacing w:after="160"/>');
        }
        return self::package($b);
    }

    /** A Word file around these paragraphs. */
    public static function package(string $b): string
    {
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006';
        $wml = 'application/vnd.openxmlformats-officedocument.wordprocessingml';
        $parts = [
            '[Content_Types].xml' => "$head<Types xmlns=\"$pkg/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/>"
                . "<Override PartName=\"/word/document.xml\" ContentType=\"$wml.document.main+xml\"/><Override PartName=\"/word/styles.xml\" ContentType=\"$wml.styles+xml\"/></Types>",
            '_rels/.rels' => "$head<Relationships xmlns=\"$pkg/relationships\"><Relationship Id=\"rId1\" Type=\"$office/officeDocument\" Target=\"word/document.xml\"/></Relationships>",
            'word/_rels/document.xml.rels' => "$head<Relationships xmlns=\"$pkg/relationships\"><Relationship Id=\"rId1\" Type=\"$office/styles\" Target=\"styles.xml\"/></Relationships>",
            'word/styles.xml' => "$head<w:styles xmlns:w=\"" . ContractDocx::W . '"><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="21"/><w:lang w:val="en-US"/></w:rPr></w:rPrDefault>'
                . '<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults><w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style></w:styles>',
            'word/document.xml' => "$head<w:document xmlns:w=\"" . ContractDocx::W . "\"><w:body>$b<w:sectPr><w:pgSz w:w=\"12240\" w:h=\"15840\"/><w:pgMar w:top=\"1440\" w:right=\"1440\" w:bottom=\"1440\" w:left=\"1440\" w:header=\"720\" w:footer=\"720\" w:gutter=\"0\"/></w:sectPr></w:body></w:document>",
        ];
        $f = tempnam(sys_get_temp_dir(), 'nda_');
        try {
            $z = new ZipArchive();
            if ($z->open($f, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('could not write the document');
            foreach ($parts as $n => $x) $z->addFromString($n, $x);
            $z->close();
            return (string)file_get_contents($f);
        } finally {
            @unlink($f);
        }
    }

    public static function p(string $text, string $para = '', string $run = ''): string
    {
        return '<w:p>' . ($para !== '' ? "<w:pPr>$para</w:pPr>" : '') . '<w:r>' . ($run !== '' ? "<w:rPr>$run</w:rPr>" : '')
            . '<w:t xml:space="preserve">' . htmlspecialchars($text, ENT_XML1 | ENT_NOQUOTES, 'UTF-8') . '</w:t></w:r></w:p>';
    }
}
