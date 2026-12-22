import { __, sprintf } from '@wordpress/i18n';
import { ConfirmDialog } from '../components/ConfirmDialog';
import type { EntryActions } from './useEntryActions';

/** Everything the editor asks before it does something that cannot be undone by typing. */
export const ItemDialogs = ({ actions, title, isNewEntry }: { actions: EntryActions; title: string; isNewEntry: boolean }) => (
  <>
    <ConfirmDialog
      isOpen={actions.question === 'discard'}
      title={isNewEntry ? __('Remove this new entry?', 'collections-dashboard') : __('Discard your changes?', 'collections-dashboard')}
      text={isNewEntry ? __('It was never on the website. Everything you filled in here is removed.', 'collections-dashboard') : __('The entry goes back to what is on the website now.', 'collections-dashboard')}
      confirmLabel={isNewEntry ? __('Remove entry', 'collections-dashboard') : __('Discard changes', 'collections-dashboard')}
      isRisky
      onConfirm={() => void actions.discard()}
      onCancel={actions.closeQuestion}
    />
    <ConfirmDialog
      isOpen={actions.question === 'trash'}
      title={sprintf(/* translators: %s: title of the entry */ __('Remove %s?', 'collections-dashboard'), title)}
      text={__('It disappears from the website right away. An administrator can bring it back from the WordPress trash.', 'collections-dashboard')}
      confirmLabel={__('Remove entry', 'collections-dashboard')}
      isRisky
      onConfirm={() => void actions.trash()}
      onCancel={actions.closeQuestion}
    />
    <ConfirmDialog
      isOpen={actions.question === 'conflict'}
      title={__('Someone changed this in WordPress', 'collections-dashboard')}
      text={sprintf(/* translators: %s: sentence that says who changed the entry and when */ __('%s Publishing replaces that with your version.', 'collections-dashboard'), actions.conflictText)}
      confirmLabel={__('Publish my version', 'collections-dashboard')}
      onConfirm={() => void actions.publish(true)}
      onCancel={actions.closeQuestion}
    />
    <ConfirmDialog
      isOpen={actions.blocker.state === 'blocked'}
      title={__('Leave without saving?', 'collections-dashboard')}
      text={__('Your last changes are not saved yet.', 'collections-dashboard')}
      confirmLabel={__('Leave', 'collections-dashboard')}
      cancelLabel={__('Keep editing', 'collections-dashboard')}
      isRisky
      onConfirm={() => actions.blocker.proceed?.()}
      onCancel={() => actions.blocker.reset?.()}
    />
  </>
);
