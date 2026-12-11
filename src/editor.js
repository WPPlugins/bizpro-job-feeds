/**
 * Block editor entry: the "Job details" panels for Built-in Jobs.
 *
 * The field definitions arrive from PHP (BizPro_Job_Feeds_Job_Editor) as
 * window.bizproJobFeedsJobEditor, already translated.
 */
import { registerPlugin } from '@wordpress/plugins';
import JobDetails from './editor/JobDetails';
import './editor/editor.css';

const config = window.bizproJobFeedsJobEditor;

if (
	config &&
	Array.isArray( config.fields ) &&
	Array.isArray( config.groups )
) {
	registerPlugin( 'bizpro-job-feeds-job-details', {
		render: () => <JobDetails config={ config } />,
	} );
}
