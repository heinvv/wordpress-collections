import Alert from '@mui/material/Alert';
import Snackbar from '@mui/material/Snackbar';
import { createContext, type ReactNode, useCallback, useContext, useMemo, useState } from 'react';

interface Message {
  text: string;
  severity: 'success' | 'error';
}

interface Messenger {
  tell: (text: string) => void;
  tellProblem: (problem: unknown) => void;
}

const MessageContext = createContext<Messenger>({ tell: () => undefined, tellProblem: () => undefined });

export const useMessages = (): Messenger => useContext(MessageContext);

export const MessageProvider = ({ children }: { children: ReactNode }) => {
  const [message, setMessage] = useState<Message | null>(null);
  const [isOpen, setIsOpen] = useState(false);
  const show = useCallback((next: Message) => {
    setMessage(next);
    setIsOpen(true);
  }, []);
  const messenger = useMemo<Messenger>(
    () => ({
      tell: (text) => show({ text, severity: 'success' }),
      tellProblem: (problem) => show({ text: problem instanceof Error ? problem.message : String(problem), severity: 'error' }),
    }),
    [show],
  );
  return (
    <MessageContext.Provider value={messenger}>
      {children}
      <Snackbar
        open={isOpen}
        autoHideDuration={message?.severity === 'error' ? 9000 : 4000}
        onClose={(_event, reason) => reason !== 'clickaway' && setIsOpen(false)}
        anchorOrigin={{ vertical: 'bottom', horizontal: 'center' }}
      >
        <Alert severity={message?.severity ?? 'success'} variant="filled" onClose={() => setIsOpen(false)}>
          {message?.text}
        </Alert>
      </Snackbar>
    </MessageContext.Provider>
  );
};
