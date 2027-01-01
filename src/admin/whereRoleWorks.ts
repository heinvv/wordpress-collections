import { __ } from '@wordpress/i18n';
import type { WhereRoleWorks } from './adminApi';

export const whereRolesWork: WhereRoleWorks[] = ['collections', 'both', 'none'];

export const whereRoleWorksLabel = (worksIn: WhereRoleWorks) =>
  ({
    collections: __('Collections Dashboard. No access to WP-Admin', 'collections-dashboard'),
    both: __('Collections and WP-Admin', 'collections-dashboard'),
    none: __('No access to Collections', 'collections-dashboard'),
  })[worksIn];
