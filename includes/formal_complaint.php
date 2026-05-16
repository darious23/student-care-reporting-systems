<?php

/** Formal complaints use the same step-by-step process style; stored in is_ferpa / ferpa_stage columns. */
define('FORMAL_COMPLAINT_TYPE', 'Formal Complaint');

function formal_complaint_categories() {
    return [
        'Faculty / Staff Conduct' => 'Wronged or mistreated by a teacher, professor, or staff member',
        'Dirty Room / Facility' => 'Room, restroom, lab, or campus space is unclean or unsanitary',
        'Unfair Treatment' => 'Treated unfairly, ignored, or disrespected by someone in authority',
        'Harassment / Disrespect' => 'Harassing, bullying, or disrespectful behavior',
        'Classroom / Equipment' => 'Broken equipment, unsafe room conditions, or classroom problems',
        'Other' => 'Another issue that should be formally investigated',
    ];
}

function formal_process_stages() {
    return [
        'Submitted' => [
            'label' => 'Complaint submitted',
            'short' => 'Submitted',
            'desc' => 'Your formal complaint was received by the Student Care office.',
        ],
        'Acknowledged' => [
            'label' => 'Acknowledgment sent',
            'short' => 'Acknowledged',
            'desc' => 'The office confirms receipt (usually within 5 business days) and may assign someone to your case.',
        ],
        'Under Review' => [
            'label' => 'Under investigation',
            'short' => 'Investigating',
            'desc' => 'Staff review the facts—talking to involved faculty, checking rooms/facilities, or gathering evidence.',
        ],
        'Finding Issued' => [
            'label' => 'Official response issued',
            'short' => 'Response',
            'desc' => 'You receive a written outcome: what was found and what action the school will take.',
        ],
        'Appeal Requested' => [
            'label' => 'Appeal requested',
            'short' => 'Appeal',
            'desc' => 'You asked for a second review because you disagree with the outcome.',
        ],
        'Appeal Review' => [
            'label' => 'Appeal under review',
            'short' => 'Appeal review',
            'desc' => 'A supervisor or appeals officer re-examines your complaint.',
        ],
        'Closed' => [
            'label' => 'Case closed',
            'short' => 'Closed',
            'desc' => 'The complaint process is finished at the Student Care level.',
        ],
        'Escalated' => [
            'label' => 'Escalated to higher office',
            'short' => 'Escalated',
            'desc' => 'Referred to the Dean, department head, or facilities management for further action.',
        ],
    ];
}

function formal_stage_keys() {
    return array_keys(formal_process_stages());
}

function is_formal_complaint($row) {
    if (!empty($row['is_ferpa'])) {
        return true;
    }
    if (!isset($row['type'])) {
        return false;
    }
    return in_array($row['type'], [
        FORMAL_COMPLAINT_TYPE,
        'FERPA / Education Records Privacy',
    ], true);
}

function formal_stage_index($stage) {
    $keys = formal_stage_keys();
    $idx = array_search($stage, $keys, true);
    return $idx === false ? 0 : $idx;
}

function formal_status_for_stage($stage) {
    if (in_array($stage, ['Closed', 'Escalated'], true)) {
        return 'Resolved';
    }
    if (in_array($stage, ['Under Review', 'Finding Issued', 'Appeal Requested', 'Appeal Review', 'Acknowledged'], true)) {
        return 'In Progress';
    }
    return 'Pending';
}

function render_formal_timeline($currentStage) {
    $stages = formal_process_stages();
    $currentIdx = formal_stage_index($currentStage ?: 'Submitted');
    ob_start();
    ?>
    <div class="formal-timeline" role="list" aria-label="Formal complaint process">
        <?php $i = 0; foreach ($stages as $key => $info): ?>
            <?php
            $state = 'upcoming';
            if ($i < $currentIdx) {
                $state = 'done';
            } elseif ($i === $currentIdx) {
                $state = 'current';
            }
            ?>
            <div class="formal-timeline__step formal-timeline__step--<?= $state ?>" role="listitem">
                <div class="formal-timeline__marker">
                    <?php if ($state === 'done'): ?>✓<?php else: ?><?= $i + 1 ?><?php endif; ?>
                </div>
                <div class="formal-timeline__content">
                    <strong><?= htmlspecialchars($info['label']) ?></strong>
                    <p><?= htmlspecialchars($info['desc']) ?></p>
                </div>
            </div>
            <?php $i++; endforeach; ?>
    </div>
    <div class="formal-escalation-notice">
        <h4>Still not resolved?</h4>
        <p>If your complaint is not handled fairly, you may ask Student Care to <strong>escalate</strong> it to the Dean of Students, department chair, or Facilities Office. Serious safety issues should also be reported to campus security immediately.</p>
    </div>
    <?php
    return ob_get_clean();
}

// Backward-compatible aliases (DB columns unchanged)
function ferpa_allegation_types() { return formal_complaint_categories(); }
function ferpa_process_stages() { return formal_process_stages(); }
function ferpa_stage_keys() { return formal_stage_keys(); }
function is_ferpa_complaint($row) { return is_formal_complaint($row); }
function ferpa_stage_index($stage) { return formal_stage_index($stage); }
function ferpa_status_for_stage($stage) { return formal_status_for_stage($stage); }
function render_ferpa_timeline($stage) { return render_formal_timeline($stage); }
define('FERPA_CONCERN_TYPE', FORMAL_COMPLAINT_TYPE);
