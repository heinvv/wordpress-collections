import './NotFoundView.css';

export default function NotFoundView() {
	return (
		<section className="wrap not-found">
			<p className="mono muted">404</p>
			<h1 className="not-found__title">This page isn’t here.</h1>
			<p className="muted">The address may be old or mistyped. The <a href="/">homepage</a> and the <a href="/docs/">documentation</a> are.</p>
		</section>
	);
}
