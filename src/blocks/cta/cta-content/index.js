import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InnerBlocks,
	InspectorControls,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { BlockIcon } from '../../../blockIcons';

function CtaContentEdit( { clientId } ) {
	const parentId = useSelect(
		( select ) =>
			select( blockEditorStore ).getBlockRootClientId( clientId ),
		[ clientId ]
	);
	const { selectBlock } = useDispatch( blockEditorStore );
	const innerBlocksProps = useInnerBlocksProps(
		useBlockProps( { className: 'ab-cta__content' } ),
		{ templateLock: false }
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Content', 'axiom-blocks' ) }>
					<p className="ab-ctrl__help">
						{ __(
							'Alignment and width are set on the Call to Action block, under Styles > Content.',
							'axiom-blocks'
						) }
					</p>
					<button
						type="button"
						className="ab-btn"
						onClick={ () => selectBlock( parentId ) }
					>
						{ __( 'Select Call to Action', 'axiom-blocks' ) }
					</button>
				</PanelBody>
			</InspectorControls>
			<div { ...innerBlocksProps } />
		</>
	);
}

export const CtaContent = {
	name: 'axiom-blocks/cta-content',
	settings: {
		title: __( 'CTA Content', 'axiom-blocks' ),
		description: __(
			'The message part of a Call to Action. Holds any blocks.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="cta-content" />,
		edit: CtaContentEdit,
		save: () => <InnerBlocks.Content />,
	},
};
