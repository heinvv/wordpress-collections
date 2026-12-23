import { colours, files, kit, logos } from '../brand';
import Button from '../components/Button';
import FileList from '../components/FileList';
import Glazes from '../components/Glazes';
import LogoCard from '../components/LogoCard';
import SectionTitle from '../components/SectionTitle';
import Swatches from '../components/Swatches';
import { pages } from '../site';
import './BrandView.css';

export default function BrandView() {
	return (
		<div className="wrap wrap--narrow">
			<section className="brand__section brand__section--intro">
				<h1 className="brand__title">{ pages.brand.title }</h1>
				<p className="muted">Download Collections logos, icons and colours.</p>
				<p><Button href={ kit } download>Download the full kit <span className="brand__zip mono">ZIP</span></Button></p>
			</section>

			<section className="brand__section">
				<div className="brand__top"><SectionTitle>Logos and icons</SectionTitle><p className="brand__small muted">Scalable SVGs. Transparent PNGs.</p></div>
				<ul className="plain-list brand__logos">
					{ logos.map( ( logo ) => <li key={ logo.name }><LogoCard { ...logo } /></li> ) }
				</ul>
			</section>

			<section className="brand__section">
				<div className="brand__top"><SectionTitle>Other files</SectionTitle><p className="brand__small muted">For browsers, the plugin directory and sharing.</p></div>
				<FileList files={ files } />
			</section>

			<section className="brand__section">
				<SectionTitle>Our colours</SectionTitle>
				<Swatches colours={ colours } />
				<Glazes />
				<p className="brand__small muted">Vermilion is for the mark and buttons, with ink text. Navy is the one secondary colour, for heroes, closing sections, links and labels; on dark it is #8EA0FF. The five glazes of the mark, from #6C1F0C to #F9B4A3, keep their order.</p>
			</section>

			<section className="brand__section brand__section--usage">
				<SectionTitle>Usage</SectionTitle>
				<div className="brand__usage muted">
					<p>Give the logo space: half the mark’s height on every side. Keep its proportions and glaze order, and pick lettering that contrasts with the background.</p>
					<p>Our typeface is <a href="https://fonts.google.com/specimen/Outfit">Outfit</a>. The wordmark uses weight 600 with tight spacing. In the Collections Dashboard logo, “Dashboard” is weight 300, so the brand name stays first. The SVGs are outlined, so they work without the font.</p>
					<p><a href="/brand/guidelines/">Read the brand guidelines</a></p>
				</div>
			</section>
		</div>
	);
}
