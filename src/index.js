import { createRoot } from '@wordpress/element';
import { UIProvider } from './ui';
import App from './app/App';
import './app/app.css';

const root = document.getElementById( 'bizpro-job-feeds-app' );

if ( root ) {
	createRoot( root ).render(
		<UIProvider>
			<App />
		</UIProvider>
	);
}
