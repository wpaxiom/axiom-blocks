import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InnerBlocks,
} from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import {
	ABRangeControl,
	ABSelectControl,
	ABTextControl,
	ABToggleControl,
} from '../../components/ABControls';
import { ABInspectorGroups } from '../../components/ABInspectorGroups';
import { ABResponsive } from '../../components/ABResponsive';
import {
	color,
	corners,
	edge,
	hoverLift,
	px,
} from '../../components/designParts';
import { getSpacingStyle } from '../../components/SpacingPanel';
import { styleVars } from '../../components/styleVars';
import { resolveResponsive, useDeviceType } from '../../components/responsive';
import {
	ALIGN_FLEX_MAP,
	responsiveGridColumns,
} from '../../components/responsiveProps';
import { BlockIcon } from '../../blockIcons';
import {
	DisabledBlockMessage,
	isBlockEnabled,
} from '../../components/DisabledBlockMessage';
import VARS from './vars.json';

const TEMPLATE = [
	[ 'Jane Cooper', __( 'Founder', 'axiom-blocks' ) ],
	[ 'Wade Warren', __( 'Head of Design', 'axiom-blocks' ) ],
	[ 'Esther Howard', __( 'Customer Support', 'axiom-blocks' ) ],
].map( ( [ name, role ] ) => [ 'axiom-blocks/team-member', { name, role } ] );

/* Preview devices on which "photo at side" stacks, per "Stack below" setting. */
const STACKED_ON = {
	tablet: [ 'Tablet', 'Mobile' ],
	mobile: [ 'Mobile' ],
	never: [],
};

/* Built from the attributes, so parts that are switched off are not listed. */
const design = ( a ) => {
	const overlay = a.cardLayout === 'overlay';
	return {
		block: 'team',
		targets: [
			{
				noun: __( 'Card', 'axiom-blocks' ),
				states: [ 'hover' ],
				align: {
					bind: 'cardAlign',
					label: __( 'Alignment', 'axiom-blocks' ),
					responsive: true,
					full: false,
				},
				background: {
					full: true,
					prefix: 'card',
					statePrefix: { hover: 'cardHover' },
				},
				border: edge( 'card', { stateBind: {} } ),
				radius: corners( 'card' ),
				shadow: { bind: 'cardShadow' },
				padding: { type: 'cardPadding', responsive: true },
				size: {
					bind: 'cardMinHeight',
					label: __( 'Min height', 'axiom-blocks' ),
					responsive: true,
					defaultUnit: 'px',
				},
				ranges: [
					px( 'cardGap', __( 'Gap', 'axiom-blocks' ), 64, {
						responsive: true,
						default: 12,
					} ),
					hoverLift(),
				],
			},
			{
				noun: __( 'Photo', 'axiom-blocks' ),
				border: edge( 'photo' ),
				radius: corners( 'photo', {
					defaults: overlay ? '12px' : '999px',
					max: 999,
				} ),
				shadow: { bind: 'photoShadow' },
				ranges: overlay
					? undefined
					: [
							px(
								'photoWidth',
								__( 'Width', 'axiom-blocks' ),
								600,
								{
									responsive: true,
									default: 96,
								}
							),
					  ],
			},
			{
				noun: __( 'Initials', 'axiom-blocks' ),
				colors: [ color( 'initialsColor' ) ],
				background: { bind: 'initialsBg' },
				typography: 'initials',
			},
			overlay && {
				noun: __( 'Photo overlay', 'axiom-blocks' ),
				background: {
					full: true,
					prefix: 'overlay',
					image: false,
					overlay: false,
				},
			},
			{
				noun: __( 'Name', 'axiom-blocks' ),
				states: [ 'hover' ],
				colors: [ color( 'nameColor' ) ],
				typography: 'name',
			},
			a.showRole && {
				noun: __( 'Role', 'axiom-blocks' ),
				colors: [ color( 'roleColor' ) ],
				background: { bind: 'roleBg' },
				typography: 'role',
				radius: corners( 'role' ),
				padding: { type: 'rolePadding' },
			},
			a.showCaption && {
				noun: __( 'Caption', 'axiom-blocks' ),
				colors: [ color( 'captionColor' ) ],
				typography: 'caption',
			},
			a.showBio && {
				noun: __( 'Bio', 'axiom-blocks' ),
				colors: [ color( 'bioColor' ) ],
				typography: 'bio',
			},
			a.showLinks && {
				noun: __( 'Links', 'axiom-blocks' ),
				states: [ 'hover' ],
				colors: [ color( 'linksColor', __( 'Icon', 'axiom-blocks' ) ) ],
				background: { bind: 'linksBg' },
				border: edge( 'links', { stateBind: {} } ),
				radius: corners( 'links', { defaults: '8px' } ),
				ranges: [
					px(
						'linksIconSize',
						__( 'Icon size', 'axiom-blocks' ),
						48,
						{
							default: 18,
						}
					),
					px( 'linksSize', __( 'Button size', 'axiom-blocks' ), 96, {
						default: 32,
					} ),
					px( 'linksGap', __( 'Gap', 'axiom-blocks' ), 48, {
						default: 8,
					} ),
				],
			},
			{
				noun: __( 'Read more', 'axiom-blocks' ),
				states: [ 'hover' ],
				colors: [ color( 'moreColor' ) ],
				typography: 'more',
			},
			{
				noun: __( 'Popup', 'axiom-blocks' ),
				colors: [
					color( 'popupColor' ),
					color( 'popupBackdrop', __( 'Backdrop', 'axiom-blocks' ) ),
				],
				background: { bind: 'popupBg', fallback: '#ffffff' },
				radius: corners( 'popup', { defaults: '16px' } ),
				shadow: { bind: 'popupShadow' },
				padding: { type: 'popupPadding', defaults: '32px' },
				ranges: [
					px( 'popupWidth', __( 'Max width', 'axiom-blocks' ), 960, {
						default: 560,
					} ),
				],
			},
			a.showDivider && {
				noun: __( 'Divider', 'axiom-blocks' ),
				colors: [
					color( 'dividerColor', __( 'Color', 'axiom-blocks' ) ),
				],
				ranges: [
					px(
						'dividerThickness',
						__( 'Thickness', 'axiom-blocks' ),
						12,
						{
							default: 2,
						}
					),
					px( 'dividerWidth', __( 'Width', 'axiom-blocks' ), 400, {
						default: 48,
					} ),
				],
			},
		].filter( Boolean ),
	};
};

const options = ( pairs ) =>
	pairs.map( ( [ value, label ] ) => ( { value, label } ) );

function TeamSettings( { attributes, setAttributes } ) {
	const a = attributes;
	const select = ( key, label, pairs, help ) => (
		<ABSelectControl
			label={ label }
			value={ a[ key ] }
			options={ options( pairs ) }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
			help={ help }
		/>
	);
	const toggle = ( key, label, help ) => (
		<ABToggleControl
			label={ label }
			help={ help }
			checked={ !! a[ key ] }
			onChange={ ( v ) => setAttributes( { [ key ]: v } ) }
		/>
	);

	return (
		<>
			<PanelBody title={ __( 'Layout', 'axiom-blocks' ) }>
				<ABResponsive
					{ ...{ attributes, setAttributes } }
					attrKey="columns"
				>
					{ ( { value, setValue, inherited } ) => (
						<ABRangeControl
							label={ __( 'Columns', 'axiom-blocks' ) }
							value={ value || inherited || 3 }
							min={ 1 }
							max={ 6 }
							unit=""
							onChange={ ( v ) => setValue( v || 1 ) }
						/>
					) }
				</ABResponsive>
				<ABResponsive
					{ ...{ attributes, setAttributes } }
					attrKey="gap"
				>
					{ ( { value, setValue, inherited } ) => (
						<ABRangeControl
							label={ __( 'Gap', 'axiom-blocks' ) }
							value={ parseInt(
								value || inherited || '32px',
								10
							) }
							min={ 0 }
							max={ 120 }
							unit="px"
							onChange={ ( v ) => setValue( `${ v ?? 0 }px` ) }
						/>
					) }
				</ABResponsive>
				{ select( 'cardLayout', __( 'Card layout', 'axiom-blocks' ), [
					[ 'top', __( 'Photo on top', 'axiom-blocks' ) ],
					[ 'side', __( 'Photo at side', 'axiom-blocks' ) ],
					[ 'overlay', __( 'Text over photo', 'axiom-blocks' ) ],
				] ) }
				{ a.cardLayout === 'side' && (
					<>
						{ select(
							'photoSide',
							__( 'Photo side', 'axiom-blocks' ),
							[
								[ 'start', __( 'Start', 'axiom-blocks' ) ],
								[ 'end', __( 'End', 'axiom-blocks' ) ],
							]
						) }
						{ select(
							'stackAt',
							__( 'Stack below', 'axiom-blocks' ),
							[
								[ 'tablet', __( 'Tablet', 'axiom-blocks' ) ],
								[ 'mobile', __( 'Mobile', 'axiom-blocks' ) ],
								[ 'never', __( 'Never', 'axiom-blocks' ) ],
							],
							__(
								'Tablet is 780 px and narrower, which includes most phones.',
								'axiom-blocks'
							)
						) }
					</>
				) }
				{ a.cardLayout === 'overlay' &&
					toggle(
						'overlayReveal',
						__( 'Show text on hover', 'axiom-blocks' ),
						__( 'Touch screens always show it.', 'axiom-blocks' )
					) }
			</PanelBody>
			<PanelBody
				title={ __( 'Photo', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select( 'photoRatio', __( 'Shape ratio', 'axiom-blocks' ), [
					[ '1/1', '1:1' ],
					[ '4/5', '4:5' ],
					[ '3/4', '3:4' ],
					[ '16/9', '16:9' ],
					[ 'auto', __( 'Original', 'axiom-blocks' ) ],
				] ) }
				{ select( 'photoEffect', __( 'Hover effect', 'axiom-blocks' ), [
					[ 'none', __( 'None', 'axiom-blocks' ) ],
					[ 'zoom-in', __( 'Zoom in', 'axiom-blocks' ) ],
					[ 'zoom-out', __( 'Zoom out', 'axiom-blocks' ) ],
					[ 'grayscale', __( 'Gray to color', 'axiom-blocks' ) ],
					[ 'blur', __( 'Blur', 'axiom-blocks' ) ],
					[ 'rotate', __( 'Rotate', 'axiom-blocks' ) ],
					[ 'shine', __( 'Shine', 'axiom-blocks' ) ],
					[ 'slide', __( 'Slide', 'axiom-blocks' ) ],
				] ) }
			</PanelBody>
			<PanelBody
				title={ __( 'Details', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ select( 'nameTag', __( 'Name level', 'axiom-blocks' ), [
					[ 'h2', 'H2' ],
					[ 'h3', 'H3' ],
					[ 'h4', 'H4' ],
					[ 'h5', 'H5' ],
					[ 'h6', 'H6' ],
					[ 'p', __( 'Paragraph', 'axiom-blocks' ) ],
				] ) }
				{ toggle( 'showRole', __( 'Role', 'axiom-blocks' ) ) }
				{ toggle( 'showCaption', __( 'Caption', 'axiom-blocks' ) ) }
				{ toggle( 'showBio', __( 'Short bio', 'axiom-blocks' ) ) }
				{ toggle( 'showDivider', __( 'Divider', 'axiom-blocks' ) ) }
				{ toggle( 'showLinks', __( 'Links', 'axiom-blocks' ) ) }
				{ a.showLinks && (
					<>
						{ select(
							'linksPosition',
							__( 'Links position', 'axiom-blocks' ),
							[
								[ 'below', __( 'Below text', 'axiom-blocks' ) ],
								[ 'photo', __( 'Over photo', 'axiom-blocks' ) ],
							]
						) }
						{ select(
							'linkColors',
							__( 'Link colors', 'axiom-blocks' ),
							[
								[ 'custom', __( 'Custom', 'axiom-blocks' ) ],
								[ 'brand', __( 'Brand', 'axiom-blocks' ) ],
							]
						) }
					</>
				) }
				<ABTextControl
					label={ __( 'Full bio button', 'axiom-blocks' ) }
					value={ a.moreText }
					placeholder={ __( 'Read more', 'axiom-blocks' ) }
					onChange={ ( v ) => setAttributes( { moreText: v } ) }
				/>
			</PanelBody>
			<PanelBody
				title={ __( 'Search', 'axiom-blocks' ) }
				initialOpen={ false }
			>
				{ toggle(
					'personSchema',
					__( 'Person schema', 'axiom-blocks' ),
					__(
						'Describes each person to search engines: name, role, photo and links.',
						'axiom-blocks'
					)
				) }
			</PanelBody>
		</>
	);
}

function TeamGrid( { attributes } ) {
	const a = attributes;
	const device = useDeviceType();
	const align = resolveResponsive( a, 'cardAlign', device );
	const lift = parseInt( a.hoverLift, 10 ) || 0;
	const side = a.cardLayout === 'side';
	const blockProps = useBlockProps( {
		className: [
			'ab-team',
			`ab-team--${ a.cardLayout }`,
			`ab-team--fx-${ a.photoEffect }`,
			side && a.photoSide === 'end' && 'ab-team--photo-end',
			side && STACKED_ON[ a.stackAt ]?.includes( device ) && 'is-stacked',
			a.cardLayout === 'overlay' && a.overlayReveal && 'ab-team--reveal',
			a.linkColors === 'brand' && 'ab-team--brand',
			lift > 0 && 'has-hover-lift',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: {
			...styleVars( a, VARS, device ),
			'--ab-team-cols': a.columns,
			'--ab-team-cols-t': Math.min( 2, a.columns ),
			'--ab-team-ratio': a.photoRatio,
			'--ab-team-card-align': ALIGN_FLEX_MAP[ align ] ? align : undefined,
			'--ab-team-card-items': ALIGN_FLEX_MAP[ align ],
			'--ab-team-lift': lift > 0 ? `-${ lift }px` : undefined,
			gridTemplateColumns: responsiveGridColumns( a, 'columns', device ),
			...getSpacingStyle( a, device ),
		},
	} );
	const innerBlocksProps = useInnerBlocksProps( blockProps, {
		allowedBlocks: [ 'axiom-blocks/team-member' ],
		template: TEMPLATE,
		templateLock: false,
		orientation: 'horizontal',
		renderAppender: InnerBlocks.ButtonBlockAppender,
	} );
	return <div { ...innerBlocksProps } />;
}

function TeamEdit( props ) {
	if ( ! isBlockEnabled( 'team' ) ) {
		return <DisabledBlockMessage blockName="Team Members" />;
	}
	return (
		<>
			<ABInspectorGroups
				attributes={ props.attributes }
				setAttributes={ props.setAttributes }
				design={ design( props.attributes ) }
				leading={ <TeamSettings { ...props } /> }
			/>
			<TeamGrid { ...props } />
		</>
	);
}

export const Team = {
	name: 'axiom-blocks/team',
	settings: {
		title: __( 'Team Members', 'axiom-blocks' ),
		description: __(
			'A grid of people with a photo, name, role, short bio and links.',
			'axiom-blocks'
		),
		icon: <BlockIcon slug="team" />,
		example: {
			innerBlocks: TEMPLATE.map( ( [ name, attributes ] ) => ( {
				name,
				attributes,
			} ) ),
		},
		edit: TeamEdit,
		save: () => <InnerBlocks.Content />,
	},
};
