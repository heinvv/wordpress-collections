import { ConfirmDialog } from '../components/ConfirmDialog';
import type { EntryActions } from './useEntryActions';

/** Everything the editor asks before it does something that cannot be undone by typing. */
export const ItemDialogs = ({ actions, title, isNewEntry }: { actions: EntryActions; title: string; isNewEntry: boolean }) => (
  <>
    <ConfirmDialog
      isOpen={actions.question === 'discard'}
      title={isNewEntry ? 'Remove this new entry?' : 'Discard your changes?'}
      text={isNewEntry ? 'It was never on the website. Everything you filled in here is removed.' : 'The entry goes back to what is on the website now.'}
      confirmLabel={isNewEntry ? 'Remove entry' : 'Discard changes'}
      isRisky
      onConfirm={() => void actions.discard()}
      onCancel={actions.closeQuestion}
    />
    <ConfirmDialog
      isOpen={actions.question === 'trash'}
      title={`Remove ${title}?`}
      text="It disappears from the website right away. An administrator can bring it back from the WordPress trash."
      confirmLabel="Remove entry"
      isRisky
      onConfirm={() => void actions.trash()}
      onCancel={actions.closeQuestion}
    />
    <ConfirmDialog
      isOpen={actions.question === 'conflict'}
      title="Someone changed this in WordPress"
      text={`${actions.conflictText} Publishing replaces that with your version.`}
      confirmLabel="Publish my version"
      onConfirm={() => void actions.publish(true)}
      onCancel={actions.closeQuestion}
    />
    <ConfirmDialog
      isOpen={actions.blocker.state === 'blocked'}
      title="Leave without saving?"
      text="Your last changes are not saved yet."
      confirmLabel="Leave"
      cancelLabel="Keep editing"
      isRisky
      onConfirm={() => actions.blocker.proceed?.()}
      onCancel={() => actions.blocker.reset?.()}
    />
  </>
);
