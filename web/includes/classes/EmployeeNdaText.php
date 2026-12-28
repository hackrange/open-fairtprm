<?php
/**
 * EmployeeNdaText - a starting text for a confidentiality agreement with an employee, as a Word file with the fields.
 *
 * Author: Tim Rice
 * Disclaimer: Use this software at your own risk. No warranty provided.
 *
 * Confidentiality only: no noncompete, nonsolicitation, invention assignment, arbitration, repayment, choice of law or
 * venue. It is loaded as a draft. Employment counsel reviews it for every state it is used in before it is published.
 */
require_once __DIR__ . '/NdaDefaultText.php';

class EmployeeNdaText
{
    const NAME = 'Employee Confidentiality Agreement';

    /** [heading, paragraphs] */
    private const TEXT = [
        ['Why we have this agreement', ['In your work you may learn information that the Company keeps confidential. This Agreement says what that information is, how you protect it, and which rights you always keep. If any other part of this Agreement seems to conflict with Section 4 (Your protected rights) or Section 5 (Trade secret immunity notice), Sections 4 and 5 apply.']],
        ['Confidential Information', [
            '"Confidential Information" means business information that is not public, that you receive or create through your work for the Company, and that the Company takes reasonable steps to keep confidential. Examples are trade secrets, source code and technical designs, unannounced products, business plans, security information, nonpublic financial results, and customer or supplier information that the Company must keep confidential.',
            'It does not include (a) information that is or becomes public without a breach of this Agreement, (b) information you properly knew before your work for the Company or properly receive from someone who is free to share it, (c) your general skills, knowledge and experience, or (d) wages, benefits, hours and other working conditions, yours or those of other employees.']],
        ['What you agree to do', [
            'While you work for the Company you will use Confidential Information only for your work, share it only with people who are allowed to have it, and follow the Company\'s reasonable security rules.',
            'After your work ends you will not use or disclose Confidential Information. This duty lasts for two years after your last day. For a trade secret it lasts as long as the information remains a trade secret under applicable law.']],
        ['Your protected rights', [
            'Nothing in this agreement prevents you from discussing or disclosing information about unlawful acts in the workplace, such as harassment or discrimination or any other conduct that you have reason to believe is unlawful.',
            'Nothing in this Agreement limits your right, with or without telling the Company and without its permission, to: (a) report a possible violation of law to, file a charge or complaint with, communicate with, or take part in an investigation by any government agency or law enforcement, including the Securities and Exchange Commission, the Equal Employment Opportunity Commission, the National Labor Relations Board, the Occupational Safety and Health Administration, the Department of Labor, an attorney general, and a state or local human rights commission or agency; (b) receive an award for information given to an agency; (c) testify truthfully in a legal proceeding; (d) speak with an attorney of your choice; or (e) make any other disclosure that the law protects.',
            'You may discuss wages, benefits, hours, safety and other working conditions with coworkers, a union or anyone else, and act together with other employees to improve them, whether or not a union represents you.',
            'You may speak about sexual harassment, sexual assault, discrimination, retaliation, wage violations, and safety or health concerns, whether they happened to you or to someone else.',
            'The Company will not retaliate against you for using any of these rights.']],
        ['Trade secret immunity notice', [
            'Under the federal Defend Trade Secrets Act, 18 U.S.C. 1833(b), an individual will not be held criminally or civilly liable under any federal or state trade secret law for the disclosure of a trade secret that (a) is made in confidence to a federal, state, or local government official, either directly or indirectly, or to an attorney, and solely for the purpose of reporting or investigating a suspected violation of law; or (b) is made in a complaint or other document filed in a lawsuit or other proceeding, if that filing is made under seal.',
            'An individual who files a lawsuit for retaliation by an employer for reporting a suspected violation of law may disclose the trade secret to their attorney and use it in the court proceeding, if they file any document containing the trade secret under seal and do not disclose the trade secret except under a court order.']],
        ['If the law requires disclosure', ['If a court order or subpoena in a matter that is not covered by Section 4 or Section 5 requires you to disclose Confidential Information, tell the Company promptly where the law allows it, and disclose only what is required.']],
        ['When your work ends', ['Return the Company\'s devices, documents and files, or delete copies as the Company asks. You may keep documents about your own pay, benefits and terms of employment, this Agreement, and anything the law allows you to keep.']],
        ['General', [
            'This Agreement does not change the at-will or other status of your employment and does not promise employment for any period. It does not limit where you may work after you leave, whom you may work with, or what you may do with your own inventions.',
            'The law of the state where you mainly work applies where that law says so, and nothing in this Agreement takes away a right that law gives you. If a court finds that a part cannot be enforced, the rest stays in effect. A change must be in writing and signed by you and the Company.',
            'You may take time to read this Agreement, ask questions, and speak with an attorney before you sign. You receive a copy after signing. This Agreement may be signed electronically.']],
    ];

    public static function docx(): string
    {
        $p = fn(...$a) => NdaDefaultText::p(...$a);
        $b = $p('EMPLOYEE CONFIDENTIALITY AGREEMENT', '<w:jc w:val="center"/><w:spacing w:after="240"/>', '<w:b/><w:sz w:val="28"/>')
            . $p('This Employee Confidentiality Agreement (this "Agreement") is made as of {{effective_date}} between {{employer}} (the "Company") and {{employee_name}} ("you").')
            . $p('Job title: {{job_title}}. Department: {{department}}. State where you mainly work: {{work_state}}.');
        foreach (self::TEXT as $i => [$head, $paras]) {
            $b .= $p(($i + 1) . '. ' . $head, '<w:keepNext/><w:spacing w:before="200" w:after="80"/>', '<w:b/>');
            foreach ($paras as $t) $b .= $p($t);
        }
        $b .= $p('{{employee_name}}', '<w:keepNext/><w:spacing w:before="360" w:after="240"/>', '<w:b/>');
        foreach (['Signature', 'Name', 'Date'] as $k) $b .= $p("$k: [counterpartySigner{$k}_1]", '<w:keepNext/><w:spacing w:after="160"/>');
        return NdaDefaultText::package($b);
    }
}
