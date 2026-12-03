/**
 * Archive Pages: accurate Query Loop previews in an archive page's editor.
 *
 * On the site, a Query Loop that inherits its query lists the archive's posts.
 * In the editor, core previews the post type stored on the block, which
 * defaults to Posts and is hidden while inherit is on. This sets it to the
 * archive's post type, for any inherited Query Loop however it was added. The
 * front end ignores the stored post type when inheriting.
 *
 * The change doesn't mark the page as edited, the way core sets the preview's
 * posts per page. Query Loops inside synced patterns and template parts are
 * left alone, since changing them would change them everywhere they're used.
 *
 * It runs after the Query Loop's own edit component, and reads the block's
 * current attributes from the store: core's Query Loop updates its query on
 * mount from the attributes it rendered with, which would undo an earlier change.
 */
( function ( wp, settings ) {
	if ( ! settings || ! settings.postType ) {
		return;
	}

	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { createElement, useEffect } = wp.element;
	const { useSelect, useDispatch } = wp.data;
	const { store: blockEditorStore } = wp.blockEditor;

	const SHARED_PARENTS = [ 'core/block', 'core/template-part' ];

	const QueryPostType = ( { clientId, attributes } ) => {
		const query = attributes.query || {};
		const isShared = useSelect(
			( select ) =>
				select( blockEditorStore ).getBlockParentsByBlockName(
					clientId,
					SHARED_PARENTS
				).length > 0,
			[ clientId ]
		);
		const {
			__unstableMarkNextChangeAsNotPersistent: markNotPersistent,
			updateBlockAttributes,
		} = useDispatch( blockEditorStore );
		const { getBlockAttributes } = useSelect(
			( select ) => select( blockEditorStore ),
			[]
		);
		const needsUpdate =
			! isShared &&
			!! query.inherit &&
			query.postType !== settings.postType;

		useEffect( () => {
			if ( ! needsUpdate ) {
				return;
			}

			const current = getBlockAttributes( clientId )?.query || {};

			markNotPersistent();
			updateBlockAttributes( clientId, {
				query: { ...current, postType: settings.postType },
			} );
		}, [ needsUpdate ] );

		return null;
	};

	const withArchivePostType = createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( 'core/query' !== props.name ) {
				return createElement( BlockEdit, props );
			}

			return [
				createElement( BlockEdit, { key: 'edit', ...props } ),
				createElement( QueryPostType, { key: 'post-type', ...props } ),
			];
		},
		'withArchivePostType'
	);

	addFilter(
		'editor.BlockEdit',
		'vigetwp/archive-pages/query-post-type',
		withArchivePostType
	);
} )( window.wp, window.vigetwpArchivePages );
