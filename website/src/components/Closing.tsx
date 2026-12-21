import { site } from '../site';
import Button from './Button';
import './Closing.css';

/** The last section of the homepage. */
export default function Closing() {
	return (
		<div className="on-navy">
			<section className="wrap closing">
				<h2 className="closing__title">Leave the rest to WordPress.</h2>
				<p className="closing__lead">Free while in beta. Installs on the WordPress website you already have.</p>
				<div className="buttons">
					<Button href={ site.download }>Download the plugin</Button>
					<Button href="/docs/" quiet>Read the documentation</Button>
				</div>
			</section>
		</div>
	);
}
