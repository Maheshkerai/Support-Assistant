<?php

namespace MaheshKerai\SupportAssistant\Services;

/**
 * Decides whether two customer questions ask for the same thing.
 *
 * Deliberately precision-first: when in doubt the score is low, and the caller
 * falls back to documentation search. A wrong stored answer is far more costly
 * than one extra generation.
 */
class QuestionMatcher
{
    /** Verbs that express the same intent share one group. Different groups never match. */
    private const ACTIONS = [
        'setup' => ['setup', 'configure', 'configures', 'configured', 'configuring', 'configuration', 'config', 'create', 'creates', 'created', 'creating', 'creation', 'add', 'adds', 'added', 'adding', 'make', 'making', 'define', 'defining', 'set', 'establish'],
        'delete' => ['delete', 'deletes', 'deleted', 'deleting', 'deletion', 'remove', 'removes', 'removed', 'removing', 'removal', 'erase'],
        'update' => ['update', 'updates', 'updated', 'updating', 'edit', 'edits', 'edited', 'editing', 'change', 'changes', 'changed', 'changing', 'modify', 'modified', 'modifying', 'rename', 'renaming'],
        'reset' => ['reset', 'resetting', 'recover', 'recovery', 'forgot', 'forgotten', 'forget'],
        'view' => ['view', 'views', 'viewing', 'see', 'find', 'check', 'checking', 'access', 'locate', 'display'],
        'enable' => ['enable', 'enables', 'enabled', 'enabling', 'activate', 'activated', 'activating', 'activation'],
        'disable' => ['disable', 'disables', 'disabled', 'disabling', 'deactivate', 'deactivated', 'deactivating', 'deactivation'],
        'import' => ['import', 'imports', 'imported', 'importing', 'upload', 'uploads', 'uploaded', 'uploading'],
        'export' => ['export', 'exports', 'exported', 'exporting', 'download', 'downloads', 'downloaded', 'downloading'],
        'install' => ['install', 'installs', 'installed', 'installing', 'installation', 'deploy', 'deploying', 'deployment'],
        'assign' => ['assign', 'assigns', 'assigned', 'assigning', 'allocate', 'allocating', 'allocation'],
        'unassign' => ['unassign', 'unassigned', 'unassigning'],
        'publish' => ['publish', 'publishes', 'published', 'publishing'],
        'unpublish' => ['unpublish', 'unpublished', 'unpublishing'],
        'generate' => ['generate', 'generates', 'generated', 'generating', 'generation'],
        'print' => ['print', 'prints', 'printed', 'printing'],
        'send' => ['send', 'sends', 'sending', 'sent'],
        'approve' => ['approve', 'approves', 'approved', 'approving', 'approval'],
        'reject' => ['reject', 'rejects', 'rejected', 'rejecting', 'rejection', 'decline', 'declined'],
        'cancel' => ['cancel', 'cancels', 'cancelled', 'canceled', 'cancelling', 'cancellation'],
        'submit' => ['submit', 'submits', 'submitted', 'submitting', 'submission'],
        'pay' => ['pay', 'pays', 'paying'],
        'register' => ['register', 'registers', 'registered', 'registering', 'registration', 'enroll', 'enrol', 'enrollment', 'enrolment'],
        'backup' => ['backup', 'backups'],
        'restore' => ['restore', 'restores', 'restored', 'restoring'],
    ];

    private const SYNONYMS = [
        'pupil' => 'student',
        'learner' => 'student',
        'instructor' => 'teacher',
        'guardian' => 'parent',
        'administrator' => 'admin',
        'examination' => 'exam',
        'picture' => 'image',
        'photo' => 'image',
        'passcode' => 'password',
        'organisation' => 'organization',
    ];

    private const STOPWORDS = [
        'a', 'about', 'also', 'am', 'an', 'and', 'any', 'are', 'as', 'at', 'be', 'been', 'being', 'by',
        'can', 'could', 'did', 'do', 'does', 'for', 'from', 'give', 'had', 'has', 'have', 'how', 'i',
        'if', 'im', 'in', 'into', 'is', 'it', 'its', 'ive', 'just', 'may', 'me', 'might', 'must', 'my',
        'of', 'on', 'or', 'our', 'shall', 'should', 'so', 'some', 'than', 'that', 'the', 'their', 'them',
        'then', 'there', 'these', 'they', 'this', 'those', 'to', 'use', 'using', 'was', 'we', 'were', 'what',
        'when', 'where', 'which', 'who', 'why', 'will', 'with', 'would', 'you', 'your',
    ];

    /** Words that decorate a question without changing what is being asked. */
    private const FILLER = [
        'actually', 'anyone', 'define', 'detail', 'details', 'explain', 'get', 'guide', 'hello', 'help',
        'hey', 'hi', 'instruction', 'instructions', 'know', 'like', 'madam', 'method', 'need', 'new',
        'please', 'plz', 'pls', 'kindly', 'possible', 'procedure', 'process', 'show', 'sir', 'someone',
        'step', 'steps', 'tell', 'thank', 'thanks', 'tutorial', 'want', 'wants', 'way', 'ways',
        'correctly', 'easily', 'exactly', 'properly', 'quickly', 'simply',
    ];

    /** Words that change the correct answer: both questions must carry exactly the same ones. */
    private const QUALIFIERS = [
        'not', 'no', 'never', 'without', 'only', 'except', 'before', 'after', 'all', 'multiple', 'bulk',
        'single', 'first', 'last', 'error', 'fail', 'failed', 'failing', 'failure', 'issue', 'problem',
        'broken', 'missing', 'wrong', 'stuck', 'invalid', 'denied',
        'student', 'teacher', 'parent', 'admin', 'staff', 'guardian',
        'web', 'app', 'mobile', 'android', 'ios', 'api',
    ];

    /** Actions close enough that a second opinion may decide whether two questions are the same. */
    private const KINDRED_ACTIONS = ['enable', 'install', 'setup'];

    /** Openings that continue an earlier exchange. */
    private const FOLLOW_UP_OPENING = '/^(?:(?:ok|okay) )?(?:and|also|but|then|or|so what|what about|how about|what if|same for)\b/u';

    /** Words pointing back at something already mentioned. */
    private const REFERENCE_WORDS = [
        'above', 'it', 'its', 'previous', 'same', 'that', 'their', 'them', 'these', 'they', 'this', 'those',
    ];

    /** Words that name no subject of their own. */
    private const VAGUE_WORDS = ['again', 'another', 'else', 'here', 'instead', 'more', 'next', 'one', 'too', 'well'];

    /**
     * @param array<string, string> $synonyms Extra "word => canonical word" pairs.
     */
    public function __construct(private array $synonyms = []) {}

    /**
     * @return array{normalized: string, type: string, actions: list<string>, subjects: list<string>}
     */
    public function analyze(string $question): array
    {
        $normalized = $this->normalize($question);
        $tokens = $normalized === '' ? [] : explode(' ', $normalized);
        $synonyms = $this->synonymMap();
        $lookup = $this->actionLookup();

        $actions = [];
        $subjects = [];

        foreach ($tokens as $token) {
            if (isset($lookup[$token])) {
                $actions[$lookup[$token]] = true;
                continue;
            }

            if (in_array($token, self::STOPWORDS, true) || in_array($token, self::FILLER, true)) {
                continue;
            }

            $word = $this->singular($token);
            $word = $synonyms[$word] ?? $synonyms[$token] ?? $word;

            if (in_array($word, self::FILLER, true)) {
                continue;
            }

            // Single letters carry no meaning, but single digits ("class 5") do.
            if (mb_strlen($word) < 2 && !ctype_digit($word)) {
                continue;
            }

            $subjects[$word] = true;
        }

        $actions = array_keys($actions);
        $subjects = array_map('strval', array_keys($subjects));
        sort($actions);
        sort($subjects, SORT_STRING);

        return [
            'normalized' => $normalized,
            'type' => $this->questionType($normalized, $actions !== []),
            'actions' => $actions,
            'subjects' => $subjects,
        ];
    }

    /**
     * Whether a question only makes sense together with the exchange before it,
     * such as "and for teachers?" or "how do I delete it?".
     */
    public function leansOnEarlierTurn(string $question): bool
    {
        $profile = $this->analyze($question);
        if ($profile['normalized'] === '') {
            return false;
        }

        if (preg_match(self::FOLLOW_UP_OPENING, $profile['normalized']) === 1) {
            return true;
        }

        // Bare numbers ("explain step 2") and vague words name nothing on their own.
        $named = array_filter(
            array_diff($profile['subjects'], self::REFERENCE_WORDS, self::VAGUE_WORDS),
            static fn(string $term): bool => !ctype_digit($term)
        );
        if ($named === []) {
            return true;
        }

        return count($named) < 2
            && array_intersect(explode(' ', $profile['normalized']), self::REFERENCE_WORDS) !== [];
    }

    /**
     * Whether a question carries enough meaning to be matched by anything other than identical text.
     *
     * @param array{type: string, actions: list<string>, subjects: list<string>} $profile
     */
    public function isMatchable(array $profile): bool
    {
        if ($profile['subjects'] === []) {
            return false;
        }

        $signals = count($profile['subjects']) + count($profile['actions']) + ($profile['type'] !== 'how' ? 1 : 0);

        return $signals >= 2;
    }

    /**
     * Similarity of two analyzed questions, from 0.0 (different) to 1.0 (same intent).
     */
    public function similarity(array $a, array $b): float
    {
        if ($a['normalized'] !== '' && $a['normalized'] === $b['normalized']) {
            return 1.0;
        }

        if (!$this->isMatchable($a) || !$this->isMatchable($b)) {
            return 0.0;
        }

        if ($a['type'] !== $b['type'] || $a['actions'] !== $b['actions']) {
            return 0.0;
        }

        if ($this->guardedTerms($a['subjects']) !== $this->guardedTerms($b['subjects'])) {
            return 0.0;
        }

        return $this->subjectOverlap($a, $b);
    }

    /**
     * How closely two questions are related when their wording is too different to call them the same.
     * 0.0 means they certainly differ; anything higher only makes them worth a second opinion.
     */
    public function relatedness(array $a, array $b): float
    {
        if (!$this->isMatchable($a) || !$this->isMatchable($b) || $a['type'] !== $b['type']) {
            return 0.0;
        }

        $kindred = $a['actions'] === $b['actions']
            || $a['actions'] === []
            || $b['actions'] === []
            || array_diff([...$a['actions'], ...$b['actions']], self::KINDRED_ACTIONS) === [];

        if (!$kindred || $this->guardedTerms($a['subjects']) !== $this->guardedTerms($b['subjects'])) {
            return 0.0;
        }

        return $this->subjectOverlap($a, $b);
    }

    private function subjectOverlap(array $a, array $b): float
    {
        $matched = $this->countMatches($a['subjects'], $b['subjects']);

        return round((2 * $matched) / (count($a['subjects']) + count($b['subjects'])), 4);
    }

    private function normalize(string $question): string
    {
        $text = mb_strtolower(str_replace(['’', '‘'], "'", $question));

        $replacements = [
            "/\\bcan't\\b/u" => 'can not',
            "/\\bwon't\\b/u" => 'will not',
            "/n't\\b/u" => ' not',
            "/'(s|re|m|ve|ll|d)\\b/u" => '',
            '/\bcannot\b/u' => 'can not',
            '/\bunable to\b/u' => 'not',
            '/\bset(?:ting)?[\s-]+up\b/u' => 'setup',
            '/\b(?:turn|switch)(?:ing)?[\s-]+on\b/u' => 'enable',
            '/\b(?:turn|switch)(?:ing)?[\s-]+off\b/u' => 'disable',
            '/\b(?:log|sign)(?:g?ing)?[\s-]+in\b/u' => 'login',
            '/\b(?:log|sign)(?:g?ing)?[\s-]+out\b/u' => 'logout',
            '/\bsign(?:ing)?[\s-]+up\b/u' => 'register',
            '/\bback(?:ing)?[\s-]+up\b/u' => 'backup',
            '/\bget(?:ting)? rid of\b/u' => 'delete',
            '/\be[\s-]mail\b/u' => 'email',
        ];

        $text = preg_replace(array_keys($replacements), array_values($replacements), $text) ?? $text;
        // \pM keeps combining marks, so words in scripts such as Devanagari stay whole.
        $text = preg_replace('/[^\pL\pM\pN]+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function questionType(string $normalized, bool $hasAction): string
    {
        return match (true) {
            preg_match('/\bhow (?:many|much)\b/u', $normalized) === 1 => 'quantity',
            preg_match('/\bhow (?:long|often)\b/u', $normalized) === 1 => 'duration',
            preg_match('/\bwhy\b/u', $normalized) === 1 => 'why',
            preg_match('/\bwhere\b/u', $normalized) === 1 => 'where',
            preg_match('/\bwhen\b/u', $normalized) === 1 => 'when',
            preg_match('/\bwho\b/u', $normalized) === 1 => 'who',
            preg_match('/\bwhich\b/u', $normalized) === 1 => 'which',
            preg_match('/\b(?:difference|compare|versus|vs)\b/u', $normalized) === 1 => 'compare',
            !$hasAction
                && preg_match('/^(?:what|define|explain)\b/u', $normalized) === 1
                && preg_match('/\b(?:steps?|process|way|procedure)\b/u', $normalized) !== 1 => 'what',
            default => 'how',
        };
    }

    /**
     * @param list<string> $subjects
     * @return list<string>
     */
    private function guardedTerms(array $subjects): array
    {
        return array_values(array_filter(
            $subjects,
            static fn(string $term): bool => in_array($term, self::QUALIFIERS, true) || preg_match('/\pN/u', $term) === 1
        ));
    }

    private function countMatches(array $left, array $right): int
    {
        $exact = array_intersect($left, $right);
        $matched = count($exact);
        $leftRest = array_diff($left, $exact);
        $rightRest = array_diff($right, $exact);

        foreach ($leftRest as $term) {
            foreach ($rightRest as $index => $other) {
                if ($this->isTypo($term, $other)) {
                    $matched++;
                    unset($rightRest[$index]);
                    break;
                }
            }
        }

        return $matched;
    }

    private function isTypo(string $a, string $b): bool
    {
        return strlen($a) >= 7
            && strlen($b) >= 7
            && ctype_alpha($a)
            && ctype_alpha($b)
            && $a[0] === $b[0]
            && levenshtein($a, $b) === 1;
    }

    private function singular(string $word): string
    {
        if (strlen($word) <= 3 || preg_match('/^[a-z]+$/', $word) !== 1) {
            return $word;
        }

        if (str_ends_with($word, 'ies') && strlen($word) > 4) {
            return substr($word, 0, -3) . 'y';
        }

        if (preg_match('/(?:sses|ches|shes|xes)$/', $word) === 1) {
            return substr($word, 0, -2);
        }

        if (str_ends_with($word, 's') && preg_match('/(?:ss|us|is)$/', $word) !== 1) {
            return substr($word, 0, -1);
        }

        return $word;
    }

    private function actionLookup(): array
    {
        $lookup = [];
        foreach (self::ACTIONS as $group => $words) {
            foreach ($words as $word) {
                $lookup[$word] = $group;
            }
        }

        return $lookup;
    }

    private function synonymMap(): array
    {
        $map = self::SYNONYMS;
        foreach ($this->synonyms as $word => $canonical) {
            if (is_string($word) && is_string($canonical)) {
                $map[mb_strtolower($word)] = mb_strtolower($canonical);
            }
        }

        return $map;
    }
}
