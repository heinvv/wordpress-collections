import { site } from '../site';
import Button from './Button';
import TidySquares from './TidySquares';
import './Hero.css';

export default function Hero() {
	return (
		<div className="on-navy">
			<section className="wrap hero">
				<div className="hero__text">
					<p className="hero__eyebrow mono">Collections Dashboard, for WordPress</p>
					<h1 className="hero__title">WordPress runs your website. You just see your content.</h1>
					<p className="hero__lead">Everything your developer needs stays where it is, in the WordPress admin. You get a clean dashboard with your pages, products and media, and none of the rest.</p>
					<div className="buttons">
						<Button href={ site.download }>Download the plugin</Button>
						<Button href="/docs/" quiet>Read the documentation</Button>
					</div>
				</div>
				<TidySquares />
			</section>
		</div>
	);
}
