import AddIcon from '@mui/icons-material/PersonAddOutlined';
import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableContainer from '@mui/material/TableContainer';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import Typography from '@mui/material/Typography';
import { useState } from 'react';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { useMessages } from '../components/Messages';
import { Empty, Loading, Problem } from '../components/Notices';
import { Grow, PageBody, PageTop, Panel } from '../components/Page.styles';
import { usePeople, usePeopleChange } from '../queries';
import type { Person } from '../types';
import { AddPersonDialog } from './AddPersonDialog';

export const PeoplePage = () => {
  const people = usePeople();
  const { disconnect } = usePeopleChange();
  const { tell, tellProblem } = useMessages();
  const [isAdding, setIsAdding] = useState(false);
  const [leaving, setLeaving] = useState<Person | null>(null);

  const addButton = (
    <Button variant="contained" startIcon={<AddIcon />} onClick={() => setIsAdding(true)}>
      Give access
    </Button>
  );

  return (
    <PageBody>
      <PageTop>
        <Grow>
          <Typography variant="h1">People</Typography>
        </Grow>
        {addButton}
      </PageTop>
      <Typography color="textSecondary">Data managers can only use this place. The WordPress dashboard is closed for them.</Typography>
      {people.isError ? (
        <Problem error={people.error} onRetry={() => void people.refetch()} />
      ) : people.isPending ? (
        <Loading />
      ) : people.data.length === 0 ? (
        <Empty title="No data managers yet" text="Give access to someone who already has an account, or invite someone new." action={addButton} />
      ) : (
        <Panel>
          <TableContainer>
            <Table>
              <TableHead>
                <TableRow>
                  <TableCell>Name</TableCell>
                  <TableCell>Email</TableCell>
                  <TableCell align="right">Access</TableCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {people.data.map((person) => (
                  <TableRow key={person.id}>
                    <TableCell component="th" scope="row">
                      <Typography variant="subtitle2">{person.name}</Typography>
                    </TableCell>
                    <TableCell>{person.email}</TableCell>
                    <TableCell align="right">
                      <Button size="small" onClick={() => setLeaving(person)}>
                        Take away
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </TableContainer>
        </Panel>
      )}
      <Alert severity="info" variant="outlined">
        Administrators always have access and are not in this list.
      </Alert>
      <AddPersonDialog isOpen={isAdding} onClose={() => setIsAdding(false)} />
      <ConfirmDialog
        isOpen={leaving !== null}
        title={`Take away access for ${leaving?.name}?`}
        text="They are signed out and become a subscriber on this site. Their account and everything they published stay."
        confirmLabel="Take away access"
        isRisky
        onCancel={() => setLeaving(null)}
        onConfirm={() => {
          if (leaving) {
            disconnect.mutate(leaving.id, { onSuccess: () => tell(`${leaving.name} has no access any more.`), onError: tellProblem });
          }
          setLeaving(null);
        }}
      />
    </PageBody>
  );
};
