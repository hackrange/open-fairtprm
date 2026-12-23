<?php
// UnifiedAssessmentService: Domain maturity scores and framework compliance from the responses. A trait of
// UnifiedAssessmentService: methods only; its constants and properties stay on the class.

trait UnifiedAssessmentServiceScoring
{

    // =========================================================================
    // FAIRSCORE CALCULATION
    // =========================================================================

    public function calculateDomainScores(int $assessmentId): array {
        $domains = $this->getDomains();
        $scores = [];

        foreach ($domains as $domain) {
            $responses = $this->db->fetchAll(
                "SELECT r.maturity_rating, r.conformity_status
                 FROM grc_assessment_responses r
                 JOIN grc_unified_questions q ON q.id = r.question_id
                 WHERE r.assessment_id = :aid AND q.domain_id = :did",
                [':aid' => $assessmentId, ':did' => $domain['id']]
            );

            $total = count($responses);
            $answered = 0;
            $sum = 0;
            $conforming = 0;
            $partial = 0;
            $nonConforming = 0;
            $na = 0;

            foreach ($responses as $r) {
                if ($r['conformity_status'] === 'not_applicable') {
                    $na++;
                    continue;
                }
                if ($r['maturity_rating'] !== null) {
                    $answered++;
                    $sum += (int)$r['maturity_rating'];
                }
                if ($r['conformity_status'] === 'conforming') $conforming++;
                elseif ($r['conformity_status'] === 'partial') $partial++;
                elseif ($r['conformity_status'] === 'non_conforming') $nonConforming++;
            }

            $avgScore = $answered > 0 ? round($sum / $answered, 2) : null;

            // Upsert domain score
            $existing = $this->db->fetchOne(
                'SELECT id FROM grc_assessment_domain_scores WHERE assessment_id = :aid AND domain_id = :did',
                [':aid' => $assessmentId, ':did' => $domain['id']]
            );

            $scoreData = [
                'average_score' => $avgScore,
                'questions_total' => $total,
                'questions_answered' => $answered,
                'conforming_count' => $conforming,
                'partial_count' => $partial,
                'non_conforming_count' => $nonConforming,
                'not_applicable_count' => $na,
            ];

            if ($existing) {
                $this->db->update('grc_assessment_domain_scores', $scoreData, 'id = :id', [':id' => $existing['id']]);
            } else {
                $scoreData['assessment_id'] = $assessmentId;
                $scoreData['domain_id'] = $domain['id'];
                $this->db->insert('grc_assessment_domain_scores', $scoreData);
            }

            $scores[] = array_merge($scoreData, [
                'domain_code' => $domain['domain_code'],
                'domain_name' => $domain['name'],
            ]);
        }

        // Calculate overall FairScore
        $totalAnswered = 0;
        $totalSum = 0;
        foreach ($scores as $s) {
            if ($s['average_score'] !== null) {
                $totalAnswered += $s['questions_answered'];
                $totalSum += $s['average_score'] * $s['questions_answered'];
            }
        }
        $overallScore = $totalAnswered > 0 ? round($totalSum / $totalAnswered, 2) : null;

        // Calculate overall compliance percentage
        $totalQ = array_sum(array_column($scores, 'questions_total'));
        $totalNA = array_sum(array_column($scores, 'not_applicable_count'));
        $totalConforming = array_sum(array_column($scores, 'conforming_count'));
        $applicableQ = $totalQ - $totalNA;
        $compliancePct = $applicableQ > 0 ? round(($totalConforming / $applicableQ) * 100, 2) : null;

        // Update assessment header
        $this->db->update('grc_assessments', [
            'overall_fairscore' => $overallScore,
            'overall_compliance_pct' => $compliancePct,
        ], 'id = :id', [':id' => $assessmentId]);

        return [
            'domain_scores' => $scores,
            'overall_fairscore' => $overallScore,
            'overall_compliance_pct' => $compliancePct,
        ];
    }

    public function getDomainScores(int $assessmentId): array {
        return $this->db->fetchAll(
            'SELECT ds.*, d.domain_code, d.name as domain_name
             FROM grc_assessment_domain_scores ds
             JOIN grc_security_domains d ON d.id = ds.domain_id
             WHERE ds.assessment_id = :aid
             ORDER BY d.sort_order, d.id',
            [':aid' => $assessmentId]
        );
    }

    // =========================================================================
    // FRAMEWORK COMPLIANCE SCORES
    // =========================================================================

    public function calculateFrameworkCompliance(int $assessmentId): array {
        $frameworks = $this->db->fetchAll(
            'SELECT DISTINCT f.id, f.code, f.name
             FROM grc_question_framework_map qfm
             JOIN grc_frameworks f ON f.id = qfm.framework_id
             WHERE f.is_active = 1
             ORDER BY f.sort_order, f.id'
        );

        $results = [];
        foreach ($frameworks as $fw) {
            // Every question mapped to this framework, once, however many requirements it is mapped to
            $mappedResponses = $this->db->fetchAll(
                "SELECT DISTINCT r.question_id, r.maturity_rating, r.conformity_status
                 FROM grc_question_framework_map qfm
                 JOIN grc_assessment_responses r ON r.question_id = qfm.question_id AND r.assessment_id = :aid
                 WHERE qfm.framework_id = :fid",
                [':aid' => $assessmentId, ':fid' => $fw['id']]
            );

            $total = count($mappedResponses);
            $conforming = 0;
            $partial = 0;
            $nonConforming = 0;
            $na = 0;
            $maturitySum = 0;
            $maturityCount = 0;

            foreach ($mappedResponses as $mr) {
                if ($mr['conformity_status'] === 'conforming') $conforming++;
                elseif ($mr['conformity_status'] === 'partial') $partial++;
                elseif ($mr['conformity_status'] === 'non_conforming') $nonConforming++;
                elseif ($mr['conformity_status'] === 'not_applicable') $na++;
                if ($mr['maturity_rating'] !== null) {
                    $maturitySum += (int)$mr['maturity_rating'];
                    $maturityCount++;
                }
            }

            $applicable = $total - $na;
            $pct = $applicable > 0 ? round((($conforming + $partial * 0.5) / $applicable) * 100, 2) : null;
            $avgMaturity = $maturityCount > 0 ? round($maturitySum / $maturityCount, 2) : null;

            $results[] = [
                'framework_code' => $fw['code'],
                'framework_name' => $fw['name'],
                'total_mapped' => $total,
                'conforming' => $conforming,
                'partial' => $partial,
                'non_conforming' => $nonConforming,
                'not_applicable' => $na,
                'compliance_pct' => $pct,
                'avg_maturity' => $avgMaturity,
                'maturity_count' => $maturityCount,
            ];
        }

        return $results;
    }
}
