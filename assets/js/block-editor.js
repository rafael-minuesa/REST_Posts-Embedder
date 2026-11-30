/**
 * "Posts Grid" block, editor side. Plain JavaScript, no build step.
 *
 * The block is dynamic: the preview comes from the server through
 * ServerSideRender, and save() stores attributes only.
 */
(function (wp, data) {
    'use strict';

    if (!wp || !wp.blocks || !data) {
        return;
    }

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n.__;
    var blockEditor = wp.blockEditor || wp.editor;
    var InspectorControls = blockEditor.InspectorControls;
    var components = wp.components;
    var PanelBody = components.PanelBody;
    var SelectControl = components.SelectControl;
    var RangeControl = components.RangeControl;
    var ToggleControl = components.ToggleControl;
    var ExternalLink = components.ExternalLink;
    var ServerSideRender = wp.serverSideRender;
    var useSelect = wp.data && wp.data.useSelect;
    var useBlockProps = blockEditor.useBlockProps;

    function sourceOptions() {
        var options = [{ value: data.localSource, label: __('This site', 'rest-posts-embedder') }];
        data.sources.forEach(function (source) {
            if (source.id !== data.localSource) {
                options.push({ value: source.id, label: source.name });
            }
        });
        return options;
    }

    function layoutOptions() {
        return data.layouts.map(function (layout) {
            return { value: layout.id, label: layout.label };
        });
    }

    function useCategories() {
        if (!useSelect) {
            return [];
        }
        return useSelect(function (select) {
            return select('core').getEntityRecords('taxonomy', 'category', { per_page: 100, hide_empty: true, context: 'view' });
        }, []) || [];
    }

    function LocalQueryPanel(props) {
        var attributes = props.attributes;
        var setAttributes = props.setAttributes;
        var categories = useCategories();
        var categoryOptions = [{ value: '', label: __('All categories', 'rest-posts-embedder') }].concat(
            categories.map(function (term) {
                return { value: term.slug, label: term.name };
            })
        );

        return el(PanelBody, { title: __('Posts from this site', 'rest-posts-embedder'), initialOpen: true },
            el(SelectControl, {
                label: __('Category', 'rest-posts-embedder'),
                value: attributes.category,
                options: categoryOptions,
                onChange: function (value) { setAttributes({ category: value }); }
            }),
            el(SelectControl, {
                label: __('Order by', 'rest-posts-embedder'),
                value: attributes.orderby,
                options: [
                    { value: 'date', label: __('Publication date', 'rest-posts-embedder') },
                    { value: 'modified', label: __('Last modified', 'rest-posts-embedder') },
                    { value: 'title', label: __('Title', 'rest-posts-embedder') },
                    { value: 'comment_count', label: __('Number of comments', 'rest-posts-embedder') }
                ],
                onChange: function (value) { setAttributes({ orderby: value }); }
            }),
            el(SelectControl, {
                label: __('Order', 'rest-posts-embedder'),
                value: attributes.order,
                options: [
                    { value: 'DESC', label: __('Descending', 'rest-posts-embedder') },
                    { value: 'ASC', label: __('Ascending', 'rest-posts-embedder') }
                ],
                onChange: function (value) { setAttributes({ order: value }); }
            }),
            el(RangeControl, {
                label: __('Skip posts', 'rest-posts-embedder'),
                help: __('Number of posts to leave out at the start.', 'rest-posts-embedder'),
                value: attributes.offset,
                min: 0,
                max: data.maxOffset,
                onChange: function (value) { setAttributes({ offset: value || 0 }); }
            })
        );
    }

    function edit(props) {
        var attributes = props.attributes;
        var setAttributes = props.setAttributes;
        var isLocal = attributes.source === data.localSource;
        var wrapperProps = useBlockProps ? useBlockProps() : { className: props.className };

        var sourcePanel = el(PanelBody, { title: __('Feed', 'rest-posts-embedder'), initialOpen: true },
            el(SelectControl, {
                label: __('Source', 'rest-posts-embedder'),
                value: attributes.source,
                options: sourceOptions(),
                help: isLocal
                    ? __('Posts published on this site.', 'rest-posts-embedder')
                    : __('A feed source set up in the plugin settings. Its number of posts is set there.', 'rest-posts-embedder'),
                onChange: function (value) { setAttributes({ source: value }); }
            }),
            // In a block of its own, so it keeps a gap to the control below.
            data.settingsUrl ? el('p', { style: { marginTop: 0, marginBottom: '16px' } },
                el(ExternalLink, { href: data.settingsUrl }, __('Manage feed sources', 'rest-posts-embedder'))
            ) : null,
            isLocal ? el(RangeControl, {
                label: __('Number of posts', 'rest-posts-embedder'),
                help: __('Per batch. "Load More" shows the next batch.', 'rest-posts-embedder'),
                value: attributes.count,
                min: 1,
                max: data.maxCount,
                allowReset: true,
                onChange: function (value) { setAttributes({ count: value }); }
            }) : null
        );

        var displayPanel = el(PanelBody, { title: __('Display', 'rest-posts-embedder'), initialOpen: true },
            el(SelectControl, {
                label: __('Layout', 'rest-posts-embedder'),
                value: attributes.layout,
                options: layoutOptions(),
                onChange: function (value) { setAttributes({ layout: value }); }
            }),
            el(RangeControl, {
                label: __('Columns', 'rest-posts-embedder'),
                help: __('Empty uses the plugin\'s Styling setting.', 'rest-posts-embedder'),
                value: attributes.columns,
                min: 1,
                max: data.maxColumns,
                allowReset: true,
                onChange: function (value) { setAttributes({ columns: value }); }
            }),
            el(RangeControl, {
                label: __('Columns on tablets', 'rest-posts-embedder'),
                value: attributes.columnsTablet,
                min: 1,
                max: data.maxColumns,
                allowReset: true,
                onChange: function (value) { setAttributes({ columnsTablet: value }); }
            }),
            el(SelectControl, {
                label: __('Excerpt length in', 'rest-posts-embedder'),
                value: attributes.excerptUnit,
                options: [
                    { value: 'words', label: __('Words', 'rest-posts-embedder') },
                    { value: 'characters', label: __('Characters', 'rest-posts-embedder') }
                ],
                onChange: function (value) { setAttributes({ excerptUnit: value }); }
            }),
            el(RangeControl, {
                label: __('Excerpt length', 'rest-posts-embedder'),
                help: attributes.excerptUnit === 'characters'
                    ? __('0 shows the whole excerpt. Empty uses the plugin setting.', 'rest-posts-embedder')
                    : __('Empty uses the plugin setting.', 'rest-posts-embedder'),
                value: attributes.excerptLength,
                min: attributes.excerptUnit === 'characters' ? 0 : 1,
                max: attributes.excerptUnit === 'characters' ? 2000 : 200,
                allowReset: true,
                onChange: function (value) { setAttributes({ excerptLength: value }); }
            }),
            el(ToggleControl, {
                label: __('Show "Load More" button', 'rest-posts-embedder'),
                checked: attributes.loadMore !== false,
                onChange: function (value) { setAttributes({ loadMore: value }); }
            })
        );

        return el(Fragment, null,
            el(InspectorControls, null, sourcePanel, isLocal ? el(LocalQueryPanel, props) : null, displayPanel),
            el('div', wrapperProps,
                el(ServerSideRender, { block: data.name, attributes: attributes })
            )
        );
    }

    wp.blocks.registerBlockType(data.name, {
        apiVersion: 3,
        title: __('Posts Grid', 'rest-posts-embedder'),
        description: __('Posts from this site or from another WordPress site, as cards in a grid.', 'rest-posts-embedder'),
        category: 'widgets',
        icon: 'grid-view',
        keywords: [__('posts', 'rest-posts-embedder'), __('blog', 'rest-posts-embedder'), __('embed', 'rest-posts-embedder'), 'rest'],
        supports: { align: ['wide', 'full'], html: false },
        edit: edit,
        save: function () {
            return null;
        }
    });
}(window.wp, window.restPostsEmbedderBlock));
