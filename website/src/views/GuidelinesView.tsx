import ColourShares from '../components/ColourShares';
import Donts from '../components/Donts';
import Imagery from '../components/Imagery';
import SectionTitle from '../components/SectionTitle';
import VoiceTable from '../components/VoiceTable';
import './GuidelinesView.css';

const shares = [
	{ name: 'Paper', share: 60, value: '#fafafa' },
	{ name: 'Ink', share: 22, value: '#141414' },
	{ name: 'Vermilion', share: 7, value: '#f0441a' },
	{ name: 'Navy', share: 8, value: '#14215e' },
	{ name: 'Glazes', share: 3, value: '#ad3113' },
];
const voice = [
	{ yes: 'Saved. It is not on the website yet.', no: 'Success! Your changes have been saved!' },
	{ yes: 'Publish 3 changes', no: 'Submit' },
	{ yes: 'Fields from ACF show up by themselves.', no: 'Seamlessly integrates with your favourite tools.' },
];

export default function GuidelinesView() {
	return (
		<>
			<div className="guidelines__cover">
				<div className="wrap wrap--narrow guidelines__cover-text">
					<p className="mono">Brand guidelines 1.0</p>
					<h1 className="guidelines__title">Formal, quiet,<br />in service of others.</h1>
				</div>
			</div>
			<div className="wrap wrap--narrow">
				<section className="guidelines__section guidelines__section--split">
					<SectionTitle>Our story</SectionTitle>
					<div className="guidelines__stack">
						<p className="guidelines__text guidelines__text--big">Collections is the clean, light place where people look after the content of their website. The brand is formal and anonymous: it supports our clients’ identities and stays in the background.</p>
						<p className="guidelines__text muted">Inside the app, the client’s theme leads. Out in the world, on the website, the plugin page and in decks, the brand uses paper and ink, vermilion in five glazes, one secondary colour, navy, and abstract shapes.</p>
					</div>
				</section>

				<section className="guidelines__section">
					<SectionTitle>Logo: please don’t</SectionTitle>
					<Donts />
				</section>

				<section className="guidelines__section">
					<SectionTitle>Colour in proportion</SectionTitle>
					<p className="guidelines__text muted">Mostly paper and ink. Vermilion is a signal, not a background for long text. Navy is for hero and closing sections, and small things like links and labels.</p>
					<ColourShares shares={ shares } />
				</section>

				<section className="guidelines__section guidelines__section--split">
					<SectionTitle>Type</SectionTitle>
					<div className="guidelines__stack">
						<p className="guidelines__outfit">Outfit 600</p>
						<p className="guidelines__outfit-text">Outfit 400 for text, in sentence case everywhere.</p>
						<p className="guidelines__geist-mono muted">Geist Mono for code, numbers and labels.</p>
					</div>
				</section>

				<section className="guidelines__section">
					<SectionTitle>Imagery</SectionTitle>
					<p className="guidelines__text muted">Use abstract shapes built from the brand colours: grids of squares, glaze bands, rings and soft colour fields. High-level photography of architecture or materials can work too, if it is calm and has no people or recognisable places. No art, no historical references, no illustrations. Let the image frame the app, and keep text off its busiest part.</p>
					<Imagery />
				</section>

				<section className="guidelines__section">
					<SectionTitle>Voice</SectionTitle>
					<p className="guidelines__text muted">A helpful colleague: short, direct, friendly, never cute. Say what happens to the website.</p>
					<VoiceTable examples={ voice } />
				</section>
				<p className="guidelines__back"><a href="/brand/">Back to brand assets</a></p>
			</div>
		</>
	);
}
