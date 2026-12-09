<?php

declare(strict_types=1);

namespace App\Models;

use Config\Database;
use PDO;

final class AnalyticsReport
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(int $userId, ?int $chatbotId = null): array
    {
        $botClause = ($chatbotId !== null && $chatbotId > 0) ? ' AND c.id = :chatbot_id' : '';
        $params = ['user_id' => $userId];
        if ($chatbotId !== null && $chatbotId > 0) {
            $params['chatbot_id'] = $chatbotId;
        }

        // Bot replies: matched vs fallback
        $msgStmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_bot_replies,
                SUM(CASE WHEN m.match_type IS NOT NULL AND m.match_type <> 'fallback' THEN 1 ELSE 0 END) AS matched_replies,
                SUM(CASE WHEN m.match_type = 'fallback' THEN 1 ELSE 0 END) AS fallback_replies,
                ROUND(AVG(COALESCE(m.match_score, 0)), 1) AS avg_score
             FROM messages m
             INNER JOIN chatbots c ON c.id = m.chatbot_id
             WHERE c.user_id = :user_id AND m.sender_type = 'bot'{$botClause}"
        );
        $msgStmt->execute($params);
        $msgRow = $msgStmt->fetch() ?: [];

        $totalReplies = (int) ($msgRow['total_bot_replies'] ?? 0);
        $matchedReplies = (int) ($msgRow['matched_replies'] ?? 0);
        $fallbackReplies = (int) ($msgRow['fallback_replies'] ?? 0);
        $matchRatePct = $totalReplies > 0 ? round(($matchedReplies / $totalReplies) * 100, 1) : 0.0;

        // Conversations & Leads
        $convStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM conversations conv
             INNER JOIN chatbots c ON c.id = conv.chatbot_id
             WHERE c.user_id = :user_id{$botClause}"
        );
        $convStmt->execute($params);
        $totalConversations = (int) $convStmt->fetchColumn();

        $leadStmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_leads,
                SUM(CASE WHEN l.status = 'converted' THEN 1 ELSE 0 END) AS converted_leads
             FROM leads l
             INNER JOIN chatbots c ON c.id = l.chatbot_id
             WHERE c.user_id = :user_id{$botClause}"
        );
        $leadStmt->execute($params);
        $leadRow = $leadStmt->fetch() ?: [];
        $totalLeads = (int) ($leadRow['total_leads'] ?? 0);
        $convertedLeads = (int) ($leadRow['converted_leads'] ?? 0);
        $leadConversionPct = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0.0;

        // Top matched Q&As
        $topQStmt = $this->db->prepare(
            "SELECT td.id, td.question, td.hit_count, c.name AS chatbot_name
             FROM training_data td
             INNER JOIN chatbots c ON c.id = td.chatbot_id
             WHERE c.user_id = :user_id{$botClause}
             ORDER BY td.hit_count DESC, td.id DESC
             LIMIT 8"
        );
        $topQStmt->execute($params);
        $topQuestions = $topQStmt->fetchAll();

        // Top pending unanswered clusters
        $unansStmt = $this->db->prepare(
            "SELECT uq.id, uq.question, uq.occurrence_count, uq.last_asked_at, c.name AS chatbot_name, uq.chatbot_id
             FROM unanswered_questions uq
             INNER JOIN chatbots c ON c.id = uq.chatbot_id
             WHERE c.user_id = :user_id AND uq.status = 'pending'{$botClause}
             ORDER BY uq.occurrence_count DESC, uq.last_asked_at DESC
             LIMIT 8"
        );
        $unansStmt->execute($params);
        $unansweredClusters = $unansStmt->fetchAll();

        // Daily engagement trend (last 14 days)
        $dailyStmt = $this->db->prepare(
            "SELECT DATE(m.created_at) AS day_key,
                    SUM(CASE WHEN m.sender_type = 'bot' AND m.match_type <> 'fallback' THEN 1 ELSE 0 END) AS matched,
                    SUM(CASE WHEN m.sender_type = 'bot' AND m.match_type = 'fallback' THEN 1 ELSE 0 END) AS fallback
             FROM messages m
             INNER JOIN chatbots c ON c.id = m.chatbot_id
             WHERE c.user_id = :user_id
               AND m.created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY){$botClause}
             GROUP BY DATE(m.created_at)
             ORDER BY day_key ASC"
        );
        $dailyStmt->execute($params);
        $dailyTrend = $dailyStmt->fetchAll();

        return [
            'total_conversations' => $totalConversations,
            'total_bot_replies' => $totalReplies,
            'matched_replies' => $matchedReplies,
            'fallback_replies' => $fallbackReplies,
            'match_rate_pct' => $matchRatePct,
            'avg_score' => (float) ($msgRow['avg_score'] ?? 0),
            'total_leads' => $totalLeads,
            'converted_leads' => $convertedLeads,
            'lead_conversion_pct' => $leadConversionPct,
            'top_questions' => $topQuestions,
            'unanswered_clusters' => $unansweredClusters,
            'daily_trend' => $dailyTrend,
        ];
    }
}
