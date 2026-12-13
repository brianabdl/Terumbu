<?php

namespace App\Enums;

/**
 * Actions that only some studio roles may take, from the permission matrix
 * in docs/prd/03-roles-and-permissions.md. Day-to-day work open to every
 * member (viewing projects, working on stages, uploading versions, answering
 * pins, posting site updates, sharing on WhatsApp) needs membership only.
 */
enum TeamPermission: string
{
    case UpdateTeam = 'team:update';
    case DeleteTeam = 'team:delete';

    case AddMember = 'member:add';
    case UpdateMember = 'member:update';
    case RemoveMember = 'member:remove';

    case CreateInvitation = 'invitation:create';
    case CancelInvitation = 'invitation:cancel';

    case ManageTemplates = 'template:manage';
    case PublishProfile = 'profile:publish';

    /** Create a project. */
    case CreateProject = 'project:create';

    /** Edit details, value and target date; hold, resume; rotate the code; edit pending stages. */
    case UpdateProject = 'project:update';

    case CancelProject = 'project:cancel';

    /** Change a revision allowance and decide additional work. */
    case ManageRevisions = 'revision:manage';

    /** Edit the payment plan, record and void payments (D-017). */
    case ManagePayments = 'payment:manage';

    /** Edit the cost estimate and its visibility for the client. */
    case ManageCosts = 'cost:manage';

    /** Edit or hide site updates posted by someone else. */
    case ModerateSiteUpdates = 'site-update:moderate';
}
