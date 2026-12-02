<?php

if (!defined('ABSPATH')) {
    exit;
}

function their_story_render_story_table($stories, $their_story_obj) {
    ob_start();
    ?>
    <table class="their-story-table">
        <thead>
            <tr>
                <th><?php echo esc_html__('Title', 'their-story'); ?></th>
                <th><?php echo esc_html__('Actions', 'their-story'); ?></th>
                <th class="ts-col-link"><?php echo esc_html__('Unique Link', 'their-story'); ?></th>
                <th class="ts-col-created"><?php echo esc_html__('Created', 'their-story'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stories as $story) :
                $unique_link    = get_post_meta($story->ID, '_story_unique_link', true);
                $story_url      = get_permalink($story->ID);
                $obfuscated_url = $their_story_obj->get_story_url_from_link($unique_link);
                $is_closed      = Their_Story::story_is_closed($story->ID);
                $has_variation  = (bool) get_post_meta($story->ID, '_their_story_variation_id', true);
            ?>
                <tr>
                    <td>
                        <div class="their-story-table-cell">
                            <a href="<?php echo esc_url($story_url); ?>" target="_blank" class="their-story-link">
                                <?php echo esc_html($story->post_title); ?>
                            </a>
                        </div>
                    </td>
                    <td>
                        <div class="their-story-actions-inline">
                            <a href="<?php echo esc_url($story_url); ?>" target="_blank" class="their-story-action-btn" title="<?php echo esc_attr__('View Story', 'their-story'); ?>">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </a>
                            <button type="button" class="their-story-action-btn their-story-password-btn" data-story-id="<?php echo esc_attr($story->ID); ?>" data-story-title="<?php echo esc_attr($story->post_title); ?>" title="<?php echo esc_attr__('Change Password', 'their-story'); ?>">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                            </button>
                            <button type="button" class="their-story-action-btn their-story-delete-btn" data-story-id="<?php echo esc_attr($story->ID); ?>" data-story-title="<?php echo esc_attr($story->post_title); ?>" title="<?php echo esc_attr__('Delete Story', 'their-story'); ?>">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                            <?php if ($is_closed && $has_variation) : ?>
                            <button type="button" class="their-story-action-btn their-story-reorder-btn" data-story-id="<?php echo esc_attr($story->ID); ?>" data-story-title="<?php echo esc_attr($story->post_title); ?>" title="<?php echo esc_attr__('Reorder', 'their-story'); ?>">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="ts-col-link">
                        <?php if ($unique_link && $obfuscated_url) : ?>
                            <div class="their-story-link-group">
                                <code class="their-story-code"><?php echo esc_html($obfuscated_url); ?></code>
                                <button type="button" class="copy-link-btn their-story-btn-small" data-link="<?php echo esc_attr($obfuscated_url); ?>">
                                    <?php echo esc_html__('Copy', 'their-story'); ?>
                                </button>
                            </div>
                        <?php else : ?>
                            <span class="their-story-muted"><?php echo esc_html__('Not generated yet', 'their-story'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="ts-col-created their-story-muted">
                        <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($story->post_date))); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    return ob_get_clean();
}

$checkout_error = isset($_GET['their_story_error']) ? sanitize_key($_GET['their_story_error']) : '';
?>

<div id="wavebackground" aria-hidden="true"></div>
<div class="wrap their-story-dashboard">
    <div class="their-story-brand-header">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="their-story-brand-logo-link" rel="home">
            <img
                src="<?php echo esc_url('https://simplepixels.s3.ap-southeast-2.amazonaws.com/sharetheirstory/wp-content/uploads/2025/12/TS001-Logo-Main-RGB.png'); ?>"
                alt="<?php echo esc_attr(get_bloginfo('name')); ?>"
                class="their-story-brand-logo"
                decoding="async"
            />
        </a>
        <h1 class="their-story-portal-heading"><?php esc_html_e('Customer Portal', 'their-story'); ?></h1>
    </div>

    <div class="ts-dashboard-tab-nav" role="tablist">
        <button class="ts-dashboard-tab ts-dashboard-tab--active" role="tab" aria-selected="true" data-ts-tab="stories" id="ts-tab-btn-stories" aria-controls="ts-tab-panel-stories">
            <?php esc_html_e('My Stories', 'their-story'); ?>
        </button>
        <button class="ts-dashboard-tab" role="tab" aria-selected="false" data-ts-tab="review" id="ts-tab-btn-review" aria-controls="ts-tab-panel-review">
            <?php esc_html_e('Review Submissions', 'their-story'); ?>
            <?php if ($total_pending > 0) : ?>
                <span class="ts-tab-badge"><?php echo esc_html($total_pending); ?></span>
            <?php endif; ?>
        </button>
    </div>

    <div id="ts-tab-panel-stories" role="tabpanel" aria-labelledby="ts-tab-btn-stories">

    <?php if ($checkout_error === 'cart') : ?>
        <div class="their-story-notice their-story-notice-error">
            <?php esc_html_e('There was a problem adding the product to your cart. Please try again.', 'their-story'); ?>
        </div>
    <?php elseif ($checkout_error === 'expired') : ?>
        <div class="their-story-notice their-story-notice-error">
            <?php esc_html_e('Your session expired. Please start the process again.', 'their-story'); ?>
        </div>
    <?php endif; ?>

    <?php
    $welcome_heading = get_option('their_story_welcome_heading', 'Welcome to Share Their Story.');
    $welcome_body    = get_option('their_story_welcome_body', "This is your dashboard, where you can create, manage and order your stories. To get started, click \"Create New Story\" above. Once your story is created, you'll receive a unique link you can share with chosen contributors — friends and family who can add their own memories and stories. When you're ready, close your story and the Share Their Story team will begin preparing your book for print.\n\nCopy and paste your unique story link into an SMS or email to your contributors.");
    $contributor_msg = get_option('their_story_contributor_message', "Hi there, I have decided to create a storybook about [insert your loved one's name] and I would love it if you could contribute some stories to their book via this Share Their Story link [insert link from below].");
    $welcome_paras   = array_filter(array_map('trim', explode("\n\n", $welcome_body)));
    ?>
    <div class="their-story-welcome-blurb">
        <p class="their-story-welcome-heading"><?php echo esc_html($welcome_heading); ?></p>
        <?php foreach ($welcome_paras as $para) : ?>
            <p><?php echo esc_html($para); ?></p>
        <?php endforeach; ?>
        <details class="their-story-welcome-message-wrap">
            <summary class="their-story-welcome-message-summary"><?php esc_html_e('Example message to send contributors', 'their-story'); ?></summary>
            <p class="their-story-welcome-message" id="ts-contributor-message"><?php echo esc_html($contributor_msg); ?></p>
            <button type="button" class="their-story-btn their-story-btn-outline their-story-btn-copy-message" id="ts-copy-message-btn"><?php esc_html_e('Copy message', 'their-story'); ?></button>
        </details>
    </div>
    <hr class="their-story-section-divider" />

    <div class="their-story-actions">
        <div class="their-story-actions-text">
            <h2 class="their-story-section-title">
                <?php
                echo wp_kses(
                    sprintf(
                        /* translators: %s: customer display name */
                        __('Stories created by <strong>%s</strong>', 'their-story'),
                        esc_html($current_user->display_name)
                    ),
                    array('strong' => array())
                );
                ?>
            </h2>
        </div>
        <button type="button" id="create-story-btn" class="their-story-btn their-story-btn-primary">
            <svg class="their-story-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            <?php echo esc_html__('Create New Story', 'their-story'); ?>
        </button>
    </div>

    <?php
    $active_stories = array();
    $closed_stories = array();
    $their_story_obj = new Their_Story();
    foreach ($stories as $story) {
        if (Their_Story::story_is_closed($story->ID)) {
            $closed_stories[] = $story;
        } else {
            $active_stories[] = $story;
        }
    }
    ?>

    <?php if (empty($stories)) : ?>
    <div class="their-story-list">
        <div class="their-story-empty">
            <svg class="their-story-empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <p class="their-story-empty-text"><?php echo esc_html__('You haven\'t created any stories yet.', 'their-story'); ?></p>
            <p class="their-story-empty-subtext"><?php echo esc_html__('Click "Create New Story" to get started!', 'their-story'); ?></p>
        </div>
    </div>
    <?php else : ?>

    <?php if (!empty($active_stories)) : ?>
    <div class="their-story-list">
        <h3 class="their-story-subsection-title"><?php echo esc_html__('Currently Open', 'their-story'); ?></h3>
        <div class="their-story-table-wrapper">
            <?php echo their_story_render_story_table($active_stories, $their_story_obj); ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($closed_stories)) : ?>
    <div class="their-story-list">
        <h3 class="their-story-subsection-title"><?php echo esc_html__('Archived Stories', 'their-story'); ?></h3>
        <div class="their-story-table-wrapper">
            <?php echo their_story_render_story_table($closed_stories, $their_story_obj); ?>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>

    </div><!-- /#ts-tab-panel-stories -->

    <div id="ts-tab-panel-review" role="tabpanel" aria-labelledby="ts-tab-btn-review" hidden>
        <?php if (empty($pending_by_story)) : ?>
            <div class="their-story-empty ts-review-empty">
                <svg class="their-story-empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="their-story-empty-text"><?php esc_html_e('No submissions waiting for review.', 'their-story'); ?></p>
            </div>
        <?php else : ?>
            <?php foreach ($pending_by_story as $group) :
                $story = $group['story'];
                $submissions = $group['submissions'];
            ?>
            <div class="ts-review-story-group" data-story-id="<?php echo esc_attr($story->ID); ?>">
                <div class="ts-review-story-header">
                    <h3 class="ts-review-story-title"><?php echo esc_html($story->post_title); ?></h3>
                    <button type="button" class="their-story-btn their-story-btn-primary ts-bulk-approve-btn" data-story-id="<?php echo esc_attr($story->ID); ?>">
                        <?php echo esc_html(sprintf(
                            /* translators: %d: number of pending submissions */
                            _n('Approve all (%d)', 'Approve all (%d)', count($submissions), 'their-story'),
                            count($submissions)
                        )); ?>
                    </button>
                </div>
                <div class="ts-review-submissions">
                    <?php foreach ($submissions as $sub) :
                        $sub_name   = get_post_meta($sub->ID, '_submission_name', true) ?: __('Anonymous', 'their-story');
                        $image_ids  = get_post_meta($sub->ID, '_submission_image_ids', true) ?: array();
                        $content    = wp_strip_all_tags($sub->post_content);
                        $preview    = mb_strlen($content) > 200 ? mb_substr($content, 0, 200) . '…' : $content;
                    ?>
                    <div class="ts-review-item" data-submission-id="<?php echo esc_attr($sub->ID); ?>">
                        <div class="ts-review-item-meta">
                            <span class="ts-review-item-name"><?php echo esc_html($sub_name); ?></span>
                            <span class="ts-review-item-date"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($sub->post_date))); ?></span>
                            <?php if (!empty($image_ids)) : ?>
                                <span class="ts-review-item-images">
                                    <?php echo esc_html(sprintf(
                                        /* translators: %d: number of photos */
                                        _n('%d photo', '%d photos', count($image_ids), 'their-story'),
                                        count($image_ids)
                                    )); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <p class="ts-review-item-preview"><?php echo esc_html($preview); ?></p>
                        <div class="ts-review-item-actions">
                            <button type="button" class="their-story-btn their-story-btn-approve ts-review-approve" data-action="approve" data-submission-id="<?php echo esc_attr($sub->ID); ?>">
                                <?php esc_html_e('Approve', 'their-story'); ?>
                            </button>
                            <button type="button" class="their-story-btn their-story-btn-delete ts-review-decline" data-action="delete" data-submission-id="<?php echo esc_attr($sub->ID); ?>">
                                <?php esc_html_e('Decline', 'their-story'); ?>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div><!-- /#ts-tab-panel-review -->

    <div class="their-story-dashboard-footer">
        <a class="their-story-logout-btn" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">
            <?php esc_html_e('Log out', 'their-story'); ?>
        </a>
        <a
            class="their-story-help-btn"
            href="<?php echo esc_url(get_option('their_story_purchases_url', 'https://sharetheirstory.com.au/my-account/')); ?>"
            target="_blank"
            rel="noopener noreferrer"
        >
            <?php esc_html_e('View Purchases', 'their-story'); ?>
        </a>
        <button type="button" class="their-story-help-btn" id="ts-help-btn">
            <?php esc_html_e('Get help', 'their-story'); ?>
        </button>
    </div>
</div>

<!-- Help / Contact Modal -->
<div id="ts-help-modal" class="ts-wizard-modal" aria-modal="true" role="dialog" aria-labelledby="ts-help-modal-title" hidden>
    <div class="ts-wizard-backdrop ts-help-backdrop"></div>
    <div class="ts-wizard-dialog" style="max-width:480px;">
        <button type="button" class="ts-wizard-close ts-help-close" aria-label="<?php esc_attr_e('Close', 'their-story'); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
        <div class="ts-wizard-step" id="ts-help-form-wrap">
            <h2 id="ts-help-modal-title" class="ts-wizard-title"><?php esc_html_e('Need Assistance?', 'their-story'); ?></h2>
            <p class="ts-wizard-lede"><?php esc_html_e('Send us a message and we\'ll get back to you shortly.', 'their-story'); ?></p>
            <div class="their-story-form-fields">
                <div class="their-story-form-field">
                    <label for="ts-help-name" class="their-story-label"><?php esc_html_e('Name', 'their-story'); ?></label>
                    <input type="text" id="ts-help-name" class="their-story-input" value="<?php echo esc_attr($current_user->display_name); ?>" />
                </div>
                <div class="their-story-form-field">
                    <label for="ts-help-email" class="their-story-label"><?php esc_html_e('Email', 'their-story'); ?></label>
                    <input type="email" id="ts-help-email" class="their-story-input" value="<?php echo esc_attr($current_user->user_email); ?>" />
                </div>
                <div class="their-story-form-field">
                    <label for="ts-help-message" class="their-story-label"><?php esc_html_e('Message', 'their-story'); ?></label>
                    <textarea id="ts-help-message" class="their-story-input" rows="5" placeholder="<?php esc_attr_e('How can we help?', 'their-story'); ?>"></textarea>
                </div>
            </div>
            <p id="ts-help-error" class="ts-reorder-error" hidden></p>
            <p id="ts-help-success" class="ts-help-success" hidden><?php esc_html_e('Your message has been sent. We\'ll be in touch soon!', 'their-story'); ?></p>
        </div>
        <div class="ts-wizard-footer">
            <button type="button" class="their-story-btn their-story-btn-primary" id="ts-help-submit" style="width:100%;">
                <?php esc_html_e('Send Message', 'their-story'); ?>
            </button>
        </div>
    </div>
</div>

<!-- Create Story Wizard Modal -->
<div id="ts-wizard-modal" class="ts-wizard-modal" aria-modal="true" role="dialog" aria-labelledby="ts-wizard-title" hidden>
    <div class="ts-wizard-backdrop"></div>
    <div class="ts-wizard-dialog">

        <button type="button" class="ts-wizard-close" aria-label="<?php esc_attr_e('Close', 'their-story'); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>

        <!-- Step indicator -->
        <div class="ts-wizard-steps" aria-hidden="true">
            <div class="ts-step ts-step--active" data-step="1">
                <div class="ts-step-circle">1</div>
                <span class="ts-step-label"><?php esc_html_e('Terms', 'their-story'); ?></span>
            </div>
            <div class="ts-step-connector"></div>
            <div class="ts-step" data-step="2">
                <div class="ts-step-circle">2</div>
                <span class="ts-step-label"><?php esc_html_e('Your Story', 'their-story'); ?></span>
            </div>
            <div class="ts-step-connector"></div>
            <div class="ts-step" data-step="3">
                <div class="ts-step-circle">3</div>
                <span class="ts-step-label"><?php esc_html_e('Choose &amp; Pay', 'their-story'); ?></span>
            </div>
        </div>

        <!-- Step 1: Terms & Conditions -->
        <div class="ts-wizard-step" id="ts-step-1">
            <h2 class="ts-wizard-title" id="ts-wizard-title"><?php esc_html_e('Terms &amp; Conditions', 'their-story'); ?></h2>
            <p class="ts-wizard-lede"><?php esc_html_e('Please read and accept our terms before creating your story.', 'their-story'); ?></p>

            <div class="ts-terms-scroll">
                <p><?php esc_html_e('By Creating a story with Share Their Story you agree to the following:', 'their-story'); ?></p>
                <?php
                $terms_default = "Payment is required before your story page is created.\nYour story page will be live once payment is confirmed.\nAll submitted contributions are subject to moderation before appearing on your story page.\nWhen you close your story, the Share Their Story team will begin preparing your book for print.\nAll content (stories and photos shared during this process) is owned by you as Customer. Share Their Story maintains a copy of the content for 3 months after the final book is delivered to you.\nAll sales are final. Please contact us if you have any questions before purchasing.";
                $terms_raw = get_option('their_story_terms_content', '');
                if (empty(trim($terms_raw))) $terms_raw = $terms_default;
                $terms_lines = array_filter(array_map('trim', explode("\n", $terms_raw)));
                echo '<ol>';
                foreach ($terms_lines as $line) {
                    echo '<li>' . esc_html($line) . '</li>';
                }
                echo '</ol>';
                ?>
            </div>

            <label class="ts-checkbox-label">
                <input type="checkbox" id="ts-terms-accept" />
                <span><?php esc_html_e('I have read and agree to the Terms &amp; Conditions.', 'their-story'); ?></span>
            </label>

            <div class="ts-wizard-footer">
                <button type="button" class="their-story-btn their-story-btn-primary ts-wizard-next" id="ts-next-1" disabled>
                    <?php esc_html_e('Next: Story Details', 'their-story'); ?>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-left:6px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Step 2: Story Details -->
        <div class="ts-wizard-step" id="ts-step-2" hidden>
            <h2 class="ts-wizard-title"><?php esc_html_e('Story Details', 'their-story'); ?></h2>
            <p class="ts-wizard-lede"><?php esc_html_e('Tell us about the story you\'re creating.', 'their-story'); ?></p>

            <div class="their-story-form-fields">
                <div class="their-story-form-field">
                    <label for="ts-story-title" class="their-story-label">
                        <?php esc_html_e('Story Title', 'their-story'); ?> <span class="ts-required" aria-hidden="true">*</span>
                    </label>
                    <input type="text" id="ts-story-title" class="their-story-input" maxlength="200"
                           placeholder="<?php esc_attr_e('e.g. Celebrating Lucy\'s 50th', 'their-story'); ?>" required />
                </div>

                <div class="their-story-form-field">
                    <label for="ts-subject-name" class="their-story-label">
                        <?php esc_html_e('First name of the person stories are about', 'their-story'); ?>
                    </label>
                    <input type="text" id="ts-subject-name" class="their-story-input" maxlength="120"
                           placeholder="<?php esc_attr_e('e.g. Lucy', 'their-story'); ?>" />
                    <p class="their-story-help-text"><?php esc_html_e('Shown on the contribution form. Defaults to the story title if left blank.', 'their-story'); ?></p>
                </div>

                <div class="their-story-form-field">
                    <label for="ts-relation-label" class="their-story-label">
                        <?php esc_html_e('Relationship phrase', 'their-story'); ?>
                    </label>
                    <input type="text" id="ts-relation-label" class="their-story-input" maxlength="120"
                           placeholder="<?php esc_attr_e('e.g. family member or friend', 'their-story'); ?>" />
                </div>

                <div class="their-story-form-field">
                    <label for="ts-story-password" class="their-story-label">
                        <?php esc_html_e('Password (optional)', 'their-story'); ?>
                    </label>
                    <input type="password" id="ts-story-password" class="their-story-input"
                           placeholder="<?php esc_attr_e('Leave blank for no password', 'their-story'); ?>" />
                    <p class="their-story-help-text"><?php esc_html_e('Restrict who can view and contribute to your story page.', 'their-story'); ?></p>
                </div>
            </div>

            <div class="ts-wizard-footer ts-wizard-footer--split">
                <button type="button" class="their-story-btn their-story-btn-secondary ts-wizard-back" id="ts-back-2">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right:6px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    <?php esc_html_e('Back', 'their-story'); ?>
                </button>
                <button type="button" class="their-story-btn their-story-btn-primary ts-wizard-next" id="ts-next-2">
                    <?php esc_html_e('Next: Choose &amp; Pay', 'their-story'); ?>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-left:6px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Step 3: Product Selection -->
        <div class="ts-wizard-step" id="ts-step-3" hidden>
            <h2 class="ts-wizard-title"><?php esc_html_e('Choose Your Book', 'their-story'); ?></h2>
            <p class="ts-wizard-lede"><?php esc_html_e('Select the book style and size that suits your story.', 'their-story'); ?></p>

            <div id="ts-products-container">
                <div class="ts-products-loading">
                    <div class="ts-spinner"></div>
                    <span><?php esc_html_e('Loading options&hellip;', 'their-story'); ?></span>
                </div>
            </div>

            <div class="ts-wizard-footer ts-wizard-footer--split">
                <button type="button" class="their-story-btn their-story-btn-secondary ts-wizard-back" id="ts-back-3">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right:6px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    <?php esc_html_e('Back', 'their-story'); ?>
                </button>
                <button type="button" class="their-story-btn their-story-btn-primary" id="ts-purchase-btn" disabled>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right:6px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <?php esc_html_e('Proceed to Checkout', 'their-story'); ?>
                </button>
            </div>
        </div>

    </div><!-- /.ts-wizard-dialog -->
</div><!-- /#ts-wizard-modal -->

<!-- Reorder Modal -->
<div id="ts-reorder-modal" class="ts-wizard-modal" aria-modal="true" role="dialog" aria-labelledby="ts-reorder-title" hidden>
    <div class="ts-wizard-backdrop"></div>
    <div class="ts-wizard-dialog" style="max-width:440px;">

        <button type="button" class="ts-wizard-close ts-reorder-close" aria-label="<?php esc_attr_e('Close', 'their-story'); ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>

        <div class="ts-wizard-content ts-wizard-step" id="ts-reorder-content">
            <h2 id="ts-reorder-title" class="ts-wizard-title"><?php esc_html_e('Reorder', 'their-story'); ?></h2>
            <p class="ts-wizard-lede" id="ts-reorder-lede"></p>

            <div class="ts-reorder-details" id="ts-reorder-details"></div>

            <div class="ts-reorder-qty-row">
                <label class="ts-attr-label" for="ts-reorder-qty"><?php esc_html_e('Quantity', 'their-story'); ?></label>
                <div class="ts-qty-stepper">
                    <button type="button" class="ts-qty-btn" id="ts-qty-minus" aria-label="<?php esc_attr_e('Decrease quantity', 'their-story'); ?>">&#8722;</button>
                    <input type="number" id="ts-reorder-qty" class="ts-qty-input" value="1" min="1" max="99" readonly>
                    <button type="button" class="ts-qty-btn" id="ts-qty-plus" aria-label="<?php esc_attr_e('Increase quantity', 'their-story'); ?>">&#43;</button>
                </div>
            </div>

            <p id="ts-reorder-error" class="ts-reorder-error" hidden></p>
        </div>

        <div class="ts-wizard-footer">
            <button type="button" class="their-story-btn their-story-btn-primary" id="ts-reorder-submit-btn" style="width:100%;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16" style="margin-right:6px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                <?php esc_html_e('Proceed to Checkout', 'their-story'); ?>
            </button>
        </div>

    </div><!-- /.ts-wizard-dialog -->
</div><!-- /#ts-reorder-modal -->
