<?php
if (!defined('ABSPATH')) {
    exit;
}

global $post;
$story_id = $post->ID;
$current_user = wp_get_current_user();
$storyteller_id = get_post_meta($story_id, '_storyteller_id', true);
$is_admin       = in_array('administrator', $current_user->roles);
$is_storyteller = in_array('storyteller', $current_user->roles) && ($storyteller_id == $current_user->ID);
$can_moderate   = $is_admin || $is_storyteller;
$can_close_story = $can_moderate || $is_storyteller;
$is_story_closed = Their_Story::story_is_closed($story_id);

$all_submissions          = Their_Story::get_story_submissions_static($story_id, false);
$approved_submissions     = Their_Story::get_story_submissions_static($story_id, true);
// Admin sees unreviewed submissions; storyteller sees admin-approved ones awaiting their review.
$pending_submissions          = array_filter($all_submissions, function ($sub) { return $sub->post_status === 'pending'; });
$customer_pending_submissions = array_filter($all_submissions, function ($sub) { return $sub->post_status === 'draft'; });

$unique_link = get_post_meta($story_id, '_story_unique_link', true);
$story_url = get_permalink($story_id);
$password = $post->post_password;
$their_story = new Their_Story();
$obfuscated_url = $their_story->get_story_url_from_link($unique_link);

$storyteller = $storyteller_id ? get_userdata((int) $storyteller_id) : null;
$display_title = get_the_title($story_id);
$display_title = preg_replace('/^Protected:\s*/i', '', $display_title);
$what_is_this_url = apply_filters('their_story_what_is_this_url', get_option('their_story_what_is_this_url', 'https://sharetheirstory.com.au/frequently-asked-questions/'));

$contribution_subject = trim((string) get_post_meta($story_id, '_their_story_contribution_subject_name', true));
if ($contribution_subject === '') {
    $contribution_subject = $display_title;
}
$contribution_relation = trim((string) get_post_meta($story_id, '_their_story_contribution_relation_label', true));
if ($contribution_relation === '') {
    $contribution_relation = __('family member or friend', 'their-story');
}
$contribution_inviter = $storyteller ? $storyteller->display_name : __('the organiser', 'their-story');
?><div class="their-story-page-content">

    <header class="their-story-intro">
        <div class="their-story-intro-body">
            <h1 class="their-story-intro-invitation">
                <?php
                echo wp_kses(
                    sprintf(
                        __('You have been invited by <span class="their-story-intro-invitation-highlight">%1$s</span> to share stories about their <span class="their-story-intro-invitation-highlight">%2$s</span> <span class="their-story-intro-invitation-highlight">%3$s</span>.', 'their-story'),
                        esc_html($contribution_inviter),
                        esc_html($contribution_relation),
                        esc_html($contribution_subject)
                    ),
                    array(
                        'span' => array(
                            'class' => true,
                        ),
                    )
                );
                ?>
            </h1>
            <?php if (has_excerpt($story_id)) : ?>
                <div class="their-story-intro-custom">
                    <?php echo wp_kses_post(wpautop(get_post($story_id)->post_excerpt)); ?>
                </div>
            <?php endif; ?>
            <p class="their-story-intro-what-wrap">
                <button type="button" class="their-story-intro-what-link" id="their-story-open-what-modal">
                    <?php echo esc_html__('What is this?', 'their-story'); ?>
                </button>
            </p>
        </div>
    </header>

    <?php if ($is_storyteller && !$is_story_closed) : ?>
    <div class="their-story-owner-notice">
        <p>
            <?php
            echo wp_kses(
                sprintf(
                    /* translators: %s: subject name */
                    __('<strong>You\'re viewing your story page.</strong> This is what contributors will see when you send them the link. Feel free to add your own story below if you\'d like.', 'their-story'),
                    esc_html($contribution_subject)
                ),
                array('strong' => array())
            );
            ?>
        </p>
    </div>
    <?php endif; ?>

    <?php if (!$is_story_closed) : ?>
        <?php include THEIR_STORY_PLUGIN_DIR . 'templates/contribution-form.php'; ?>
    <?php else : ?>
    <section class="their-story-form-section their-story-flow-section">
        <div class="their-story-notice-closed">
            <p><?php echo esc_html__('This story has been closed. No new messages can be added.', 'their-story'); ?></p>
            <?php if ($is_storyteller) : ?>
            <p><?php echo esc_html__("Your book has been closed and Grant has been notified. He'll guide you through the next steps of your order. If you have any questions please don't hesitate to reach out!", 'their-story'); ?></p>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php
    if ( ! function_exists('their_story_render_pending_list') ) :
    function their_story_render_pending_list($submissions, $story_id, $approve_label, $decline_label, $approve_all_label) { ?>
        <div class="their-story-pending-list">
            <?php foreach ($submissions as $submission) :
                $submission_name = $submission->submission_name ? $submission->submission_name : get_post_meta($submission->ID, '_submission_name', true);
                $image_ids = isset($submission->submission_image_ids) ? $submission->submission_image_ids : array();
                ?>
                <div class="their-story-submission-item their-story-pending" data-submission-id="<?php echo esc_attr($submission->ID); ?>">
                    <div class="their-story-submission-content">
                        <div class="their-story-submission-header">
                            <h3 class="their-story-submission-name"><?php echo esc_html($submission_name); ?></h3>
                            <span class="their-story-submission-date"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission->post_date))); ?></span>
                        </div>
                        <div class="their-story-submission-message">
                            <?php
                            $content = wp_strip_all_tags($submission->post_content);
                            $lines   = array_filter(array_map('trim', explode("\n", $content)));
                            echo nl2br(esc_html(implode("\n", $lines)));
                            ?>
                        </div>
                        <?php if (!empty($image_ids)) : ?>
                            <div class="their-story-submission-gallery">
                                <?php foreach ($image_ids as $image_id) :
                                    $image_url      = wp_get_attachment_image_url($image_id, 'medium');
                                    $full_image_url = wp_get_attachment_image_url($image_id, 'full');
                                    if ($image_url) : ?>
                                    <div class="their-story-gallery-item">
                                        <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($submission_name); ?>" class="their-story-gallery-image" data-full-image="<?php echo esc_url($full_image_url); ?>" />
                                    </div>
                                    <?php endif;
                                endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="their-story-submission-actions">
                        <button type="button" class="their-story-btn their-story-btn-approve" data-action="approve"><?php echo esc_html($approve_label); ?></button>
                        <button type="button" class="their-story-btn their-story-btn-delete" data-action="delete"><?php echo esc_html($decline_label); ?></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="their-story-bulk-actions">
            <button type="button" id="their-story-approve-all-btn" class="their-story-btn their-story-btn-primary" data-story-id="<?php echo esc_attr($story_id); ?>">
                <?php echo esc_html($approve_all_label); ?>
            </button>
        </div>
    <?php }
    endif;
    ?>

    <?php if ($is_admin && !empty($pending_submissions) && !$is_story_closed) : ?>
    <section class="their-story-moderation-section their-story-flow-section" aria-labelledby="their-story-pending-heading">
        <h2 id="their-story-pending-heading" class="their-story-section-title"><?php esc_html_e('Pending submissions', 'their-story'); ?></h2>
        <p class="their-story-section-lede"><?php esc_html_e('Review these before they are sent to the customer for approval.', 'their-story'); ?></p>
        <?php their_story_render_pending_list($pending_submissions, $story_id,
            __('Pass to customer', 'their-story'),
            __('Decline', 'their-story'),
            __('Pass all to customer', 'their-story')
        ); ?>
    </section>
    <?php endif; ?>

    <?php if ($is_storyteller && !empty($customer_pending_submissions) && !$is_story_closed) : ?>
    <section class="their-story-moderation-section their-story-flow-section" aria-labelledby="their-story-customer-pending-heading">
        <h2 id="their-story-customer-pending-heading" class="their-story-section-title"><?php esc_html_e('Submissions awaiting your approval', 'their-story'); ?></h2>
        <p class="their-story-section-lede"><?php esc_html_e('These have been reviewed by our team. Approve the ones you\'d like to include.', 'their-story'); ?></p>
        <?php their_story_render_pending_list($customer_pending_submissions, $story_id,
            __('Approve', 'their-story'),
            __('Decline', 'their-story'),
            __('Approve All', 'their-story')
        ); ?>
    </section>
    <?php endif; ?>

    <?php if ($is_storyteller || $can_moderate) : ?>
    <section class="their-story-messages-section their-story-flow-section" aria-labelledby="their-story-messages-heading">
        <h2 id="their-story-messages-heading" class="their-story-section-title"><?php echo esc_html__('Messages', 'their-story'); ?></h2>
        <p class="their-story-section-lede"><?php echo esc_html__('All approved messages will appear here', 'their-story'); ?></p>
        <?php if (empty($approved_submissions)) : ?>
            <div class="their-story-empty">
                <p><?php echo esc_html__('No messages yet.', 'their-story'); ?></p>
            </div>
        <?php else : ?>
            <div class="their-story-messages-list">
                <?php foreach ($approved_submissions as $submission) :
                    $submission_name = $submission->submission_name ? $submission->submission_name : get_post_meta($submission->ID, '_submission_name', true);
                    $image_ids = isset($submission->submission_image_ids) ? $submission->submission_image_ids : array();
                    ?>
                    <details class="their-story-submission-item their-story-submission-details their-story-approved" data-submission-id="<?php echo esc_attr($submission->ID); ?>">
                        <summary class="their-story-submission-summary">
                            <span class="their-story-submission-summary-main">
                                <span class="their-story-submission-name"><?php echo esc_html($submission_name); ?></span>
                                <span class="their-story-submission-date"><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($submission->post_date))); ?></span>
                            </span>
                            <span class="their-story-submission-expand-hint" aria-hidden="true"></span>
                        </summary>
                        <div class="their-story-submission-details-body">
                            <div class="their-story-submission-message">
                                <?php
                                $content = $submission->post_content;
                                $lines = explode("\n", $content);
                                $lines = array_map('trim', $lines);
                                $lines = array_filter($lines, function ($line) {
                                    return $line !== '';
                                });
                                $content = implode("\n", $lines);
                                $content = nl2br($content);
                                echo wp_kses_post($content);
                                ?>
                            </div>
                            <?php if (!empty($image_ids)) : ?>
                                <div class="their-story-submission-gallery">
                                    <?php foreach ($image_ids as $image_id) :
                                        $image_url = wp_get_attachment_image_url($image_id, 'large');
                                        $full_image_url = wp_get_attachment_image_url($image_id, 'full');
                                        if ($image_url) :
                                            ?>
                                        <div class="their-story-gallery-item">
                                            <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($submission_name); ?>" class="their-story-gallery-image" data-full-image="<?php echo esc_url($full_image_url); ?>" />
                                        </div>
                                            <?php
                                        endif;
                                    endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($can_moderate && !$is_story_closed) : ?>
                                <div class="their-story-submission-actions">
                                    <button type="button" class="their-story-btn their-story-btn-delete" data-action="delete">
                                        <?php echo esc_html__('Delete', 'their-story'); ?>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <div class="their-story-page-actions">
        <?php if ($is_storyteller || $can_moderate) : ?>
        <button type="button" class="their-story-btn their-story-btn-outline" id="their-story-open-share-modal">
            <?php echo esc_html__('Share this story', 'their-story'); ?>
        </button>
        <?php endif; ?>
        <?php if ($can_close_story && !$is_story_closed) : ?>
            <button type="button" id="close-story-btn" class="their-story-btn their-story-btn-danger">
                <?php echo esc_html__('Close story', 'their-story'); ?>
            </button>
        <?php endif; ?>
    </div>

    <div
        id="their-story-what-modal"
        class="their-story-modal"
        hidden
        aria-hidden="true"
    >
        <div class="their-story-modal-backdrop" tabindex="-1" data-their-story-close-what-modal></div>
        <div class="their-story-modal-panel" role="dialog" aria-labelledby="their-story-what-modal-title" aria-modal="true">
            <div class="their-story-modal-header">
                <h2 id="their-story-what-modal-title" class="their-story-modal-title"><?php esc_html_e('What is this?', 'their-story'); ?></h2>
                <button type="button" class="their-story-modal-close" data-their-story-close-what-modal aria-label="<?php esc_attr_e('Close', 'their-story'); ?>">&times;</button>
            </div>
            <div class="their-story-modal-body">
                <p><?php echo esc_html(sprintf(
                    __('The following process is a series of simple steps and questions that allows you to share some stories about %s; with your stories forming part of a compilation with other stories, culminating in a beautiful keepsake book.', 'their-story'),
                    $contribution_subject
                )); ?></p>
                <p style="margin-top:1rem;"><?php esc_html_e('If you are wanting more information before you proceed, here is a link to our Frequently Asked Questions.', 'their-story'); ?></p>
                <div class="their-story-modal-actions">
                    <a class="their-story-btn their-story-btn-primary" href="<?php echo esc_url($what_is_this_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View FAQs', 'their-story'); ?></a>
                </div>
            </div>
        </div>
    </div>

    <div
        id="their-story-share-modal"
        class="their-story-modal"
        hidden
        aria-hidden="true"
        role="dialog"
        aria-modal="true"
        aria-labelledby="their-story-share-modal-title"
    >
        <div class="their-story-modal-backdrop" tabindex="-1" data-their-story-close-modal></div>
        <div class="their-story-modal-panel" role="document">
            <div class="their-story-modal-header">
                <h2 id="their-story-share-modal-title" class="their-story-modal-title"><?php echo esc_html__('Share this story', 'their-story'); ?></h2>
                <button type="button" class="their-story-modal-close" data-their-story-close-modal aria-label="<?php echo esc_attr__('Close', 'their-story'); ?>">&times;</button>
            </div>
            <div class="their-story-modal-body">
                <p class="their-story-modal-lede"><?php echo esc_html__('Copy the link to invite others. If the page asks for a password, copy that too.', 'their-story'); ?></p>
                <div class="their-story-share-info">
                    <div class="their-story-share-item">
                        <span class="their-story-share-label"><?php echo esc_html__('Story link', 'their-story'); ?></span>
                        <div class="their-story-share-value">
                            <code class="their-story-code" id="story-link-code"><?php echo esc_html($obfuscated_url ? $obfuscated_url : $story_url); ?></code>
                            <button type="button" class="their-story-btn their-story-btn-copy" data-copy-target="story-link-code">
                                <?php echo esc_html__('Copy', 'their-story'); ?>
                            </button>
                        </div>
                    </div>
                    <?php if ($password) : ?>
                    <div class="their-story-share-item">
                        <span class="their-story-share-label"><?php echo esc_html__('Password', 'their-story'); ?></span>
                        <div class="their-story-share-value">
                            <code class="their-story-code" id="story-password-code"><?php echo esc_html($password); ?></code>
                            <button type="button" class="their-story-btn their-story-btn-copy" data-copy-target="story-password-code">
                                <?php echo esc_html__('Copy', 'their-story'); ?>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<?php if ($is_storyteller && !$is_story_closed) : ?>
<div id="their-story-close-warning-modal" class="their-story-modal" aria-hidden="true" hidden>
    <div class="their-story-modal-backdrop" tabindex="-1" id="their-story-close-warning-backdrop"></div>
    <div class="their-story-modal-panel" role="dialog" aria-modal="true" aria-labelledby="their-story-close-warning-title" style="max-width:440px;">
        <div class="their-story-modal-header">
            <h2 id="their-story-close-warning-title" class="their-story-modal-title" style="font-family:'Diolce',Georgia,serif;font-style:italic;"><?php esc_html_e('Submissions awaiting approval', 'their-story'); ?></h2>
        </div>
        <div class="their-story-modal-body">
            <p id="their-story-close-warning-msg"></p>
        </div>
        <div class="their-story-modal-actions" style="display:flex;gap:0.75rem;flex-wrap:wrap;padding:20px;">
            <button type="button" id="their-story-close-approve-all-btn" class="their-story-btn their-story-btn-primary" style="flex:1;">
                <?php esc_html_e('Approve all &amp; close', 'their-story'); ?>
            </button>
            <button type="button" id="their-story-close-anyway-btn" class="their-story-btn their-story-btn-secondary" style="flex:1;">
                <?php esc_html_e('Close anyway', 'their-story'); ?>
            </button>
            <button type="button" id="their-story-close-cancel-btn" class="their-story-btn their-story-btn-outline" style="width:100%;">
                <?php esc_html_e('Cancel', 'their-story'); ?>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>
