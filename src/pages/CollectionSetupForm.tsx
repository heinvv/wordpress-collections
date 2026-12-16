import Button from '@mui/material/Button';
import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import Switch from '@mui/material/Switch';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableContainer from '@mui/material/TableContainer';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import Typography from '@mui/material/Typography';
import { useEffect, useState } from 'react';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { Grow, PageTop, Panel } from '../components/Page.styles';
import { useCollectionSetup, useSaveSetup } from '../queries';
import type { Field } from '../types';

const sources: Record<Field['source'], string> = { wordpress: 'WordPress', taxonomy: 'Taxonomy', acf: 'ACF', meta: 'Meta field' };

type Visibility = Record<string, { form: boolean; list: boolean }>;

export const CollectionSetupForm = ({ name, label }: { name: string; label: string }) => {
  const setup = useCollectionSetup(name);
  const { collection } = useSaveSetup();
  const { tell, tellProblem } = useMessages();
  const [isEnabled, setIsEnabled] = useState(true);
  const [visibility, setVisibility] = useState<Visibility>({});
  const isSingle = name.startsWith('options:');

  useEffect(() => {
    if (setup.data) {
      setIsEnabled(setup.data.enabled);
      setVisibility(Object.fromEntries(setup.data.fields.map((field) => [field.id, { form: field.inForm, list: field.inList }])));
    }
  }, [setup.data]);

  if (setup.isError) {
    return <Problem error={setup.error} onRetry={() => void setup.refetch()} />;
  }
  if (setup.isPending) {
    return <Loading />;
  }

  const toggle = (field: Field, place: 'form' | 'list') =>
    setVisibility((current) => ({ ...current, [field.id]: { ...current[field.id], [place]: !current[field.id]?.[place] } }));

  return (
    <>
      <PageTop>
        <Grow>
          <FormControlLabel label={`Show ${label}`} control={<Switch checked={isEnabled} onChange={(event) => setIsEnabled(event.target.checked)} />} />
        </Grow>
        <Button
          variant="contained"
          loading={collection.isPending}
          onClick={() => collection.mutate({ name, enabled: isEnabled, fields: visibility }, { onSuccess: () => tell('Setup saved'), onError: tellProblem })}
        >
          Save setup
        </Button>
      </PageTop>
      <Panel>
        <TableContainer>
          <Table>
            <TableHead>
              <TableRow>
                <TableCell>Field</TableCell>
                <TableCell>Key</TableCell>
                <TableCell>Source</TableCell>
                <TableCell>Type</TableCell>
                <TableCell>In form</TableCell>
                {!isSingle && <TableCell>In list</TableCell>}
              </TableRow>
            </TableHead>
            <TableBody>
              {setup.data.fields.map((field) => (
                <TableRow key={field.id}>
                  <TableCell component="th" scope="row">
                    <Typography variant="subtitle2">{field.label}</Typography>
                    {!field.supported && (
                      <Typography variant="caption" color="textSecondary">
                        Read-only here
                      </Typography>
                    )}
                  </TableCell>
                  <TableCell>
                    <Typography variant="code">{field.name}</Typography>
                  </TableCell>
                  <TableCell>{sources[field.source]}</TableCell>
                  <TableCell>{field.type.replaceAll('_', ' ')}</TableCell>
                  <TableCell>
                    <Checkbox
                      checked={visibility[field.id]?.form ?? false}
                      disabled={field.id === 'core:post_title'}
                      onChange={() => toggle(field, 'form')}
                      slotProps={{ input: { 'aria-label': `Show ${field.label} in the form` } }}
                    />
                  </TableCell>
                  {!isSingle && (
                    <TableCell>
                      {field.listable && (
                        <Checkbox
                          checked={visibility[field.id]?.list ?? false}
                          onChange={() => toggle(field, 'list')}
                          slotProps={{ input: { 'aria-label': `Show ${field.label} in the list` } }}
                        />
                      )}
                    </TableCell>
                  )}
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </TableContainer>
      </Panel>
    </>
  );
};
