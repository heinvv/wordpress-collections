import mark from '../../brand-source/collections-mark.svg?url';
import { site } from '../site';
import './Footer.css';

export default function Footer() {
	return (
		<footer className="wrap">
			<div className="site-footer__line">
				<p className="site-footer__name"><img src={ mark } alt="" width="24" height="24" /> Collections, the clean dashboard for your website</p>
				<nav className="site-footer__menu" aria-label="More">
					<a href="/docs/">Docs</a>
					<a href="/changelog/">Changelog</a>
					<a href="/brand/">Brand assets</a>
					<a href="/privacy/">Privacy</a>
					<a href={ site.repository }>GitHub</a>
				</nav>
			</div>
		</footer>
	);
}
