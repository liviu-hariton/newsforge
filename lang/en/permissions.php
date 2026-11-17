<?php

declare(strict_types=1);

return [
    'groups' => [
        'access' => 'Access',
        'settings' => 'Settings',
        'content' => 'Content',
        'system' => 'System',
    ],

    'names' => [
        'users.manage' => 'Manage staff accounts',
        'roles.manage' => 'Manage roles',
        'settings.manage' => 'Change the newsroom settings',
        'scheduler.manage' => 'Manage scheduled tasks',
        'content.create' => 'Write stories (own drafts)',
        'content.edit_any' => 'Edit anyone’s stories',
        'content.publish' => 'Publish, schedule and update any story',
        'content.publish_own' => 'Publish own stories',
        'content.correct' => 'Add corrections, clarifications and updates',
        'content.unpublish' => 'Take published stories down',
        'authors.manage' => 'Manage authors and their pages',
        'pages.manage' => 'Manage pages (about, policies, contact)',
        'contacts.view' => 'Use the contacts directory (seeing details is logged)',
        'contacts.manage' => 'Manage all contacts: edit, export, delete',
        'tips.manage' => 'Configure the tip page and delete tips',
        'tips.read' => 'Read confidential tips',
        'live.post' => 'Post in their desk’s live coverage',
        'planning.view' => 'See planning and pitch ideas',
        'planning.manage' => 'Plan: assign stories, deadlines and photographers',
        'desks.manage' => 'Configure desks and workflows',
        'editorial.override' => 'Publish without the sign-offs the workflow asks for (kept in the history)',
        'trust.manage' => 'Manage the ownership and funding disclosure',
        'taxonomy.manage' => 'Manage categories, tags and topics',
        'fronts.manage' => 'Arrange the front page, section pages, menus and the breaking-news banner',
        'media.upload' => 'Upload and use images from the library',
        'media.manage' => 'Change and delete any image in the library',
        'system.view' => 'See system health and queues',
    ],

    'roles' => [
        'owner' => 'Owner',
        'administrator' => 'Administrator',
        'editor_in_chief' => 'Editor-in-chief',
        'desk_editor' => 'Desk editor',
        'copy_editor' => 'Copy editor',
        'reporter' => 'Reporter',
        'photographer' => 'Photographer',
        'contributor' => 'Contributor',
        'moderator' => 'Moderator',
        'audience_manager' => 'Audience manager',
        'ad_manager' => 'Ad manager',
        'accountant' => 'Accountant',
    ],
];
