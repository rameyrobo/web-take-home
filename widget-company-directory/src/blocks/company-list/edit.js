/**
 * WordPress dependencies
 */
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl, SelectControl, Button, Spinner } from '@wordpress/components';
import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { DndContext, closestCenter } from '@dnd-kit/core';
import { arrayMove, SortableContext, verticalListSortingStrategy, useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

/**
 * Internal dependencies
 */
import './editor.css';
import './style.css';

/**
 * Sortable Company Item Component
 */
function SortableCompanyItem({ id, company, onRemove }) {
	const { attributes, listeners, setNodeRef, transform, transition } = useSortable({ id });

	const style = {
		transform: CSS.Transform.toString(transform),
		transition,
	};

	return (
		<div ref={setNodeRef} style={style} className="company-item">
			<div className="company-item-drag" {...attributes} {...listeners}>
				<span className="dashicons dashicons-menu"></span>
			</div>
			<div className="company-item-content">
				<strong>{company.title.rendered}</strong>
				<span className="company-item-rating">⭐ {company.meta.rating}/10</span>
			</div>
			<Button
				isDestructive
				isSmall
				onClick={() => onRemove(id)}
				icon="no-alt"
			/>
		</div>
	);
}

/**
 * Edit function for the block
 *
 * @param {Object} props Block properties
 * @return {Element} Element to render.
 */
export function Edit({ attributes, setAttributes }) {
	const { selectedCompanies, displayMode, showRating, showBenefits, showCons, showFreeTrial } = attributes;
	const [availableCompanies, setAvailableCompanies] = useState([]);
	const [isLoading, setIsLoading] = useState(true);

	const blockProps = useBlockProps({
		className: 'company-list-editor',
	});

	// Fetch all companies
	useEffect(() => {
		setIsLoading(true);
		wp.apiFetch({ path: '/wp/v2/company?per_page=100&_embed' })
			.then((companies) => {
				setAvailableCompanies(companies);
				setIsLoading(false);
			})
			.catch(() => {
				setIsLoading(false);
			});
	}, []);

	// Get selected company objects
	const selectedCompanyObjects = selectedCompanies
		.map(id => availableCompanies.find(c => c.id === id))
		.filter(Boolean);

	// Handle adding a company
	const handleAddCompany = (companyId) => {
		const id = parseInt(companyId);
		if (!selectedCompanies.includes(id)) {
			setAttributes({ selectedCompanies: [...selectedCompanies, id] });
		}
	};

	// Handle removing a company
	const handleRemoveCompany = (companyId) => {
		setAttributes({
			selectedCompanies: selectedCompanies.filter(id => id !== companyId)
		});
	};

	// Handle drag end
	const handleDragEnd = (event) => {
		const { active, over } = event;

		if (active.id !== over.id) {
			const oldIndex = selectedCompanies.indexOf(active.id);
			const newIndex = selectedCompanies.indexOf(over.id);
			setAttributes({
				selectedCompanies: arrayMove(selectedCompanies, oldIndex, newIndex)
			});
		}
	};

	// Available companies for dropdown (not already selected)
	const unselectedCompanies = availableCompanies.filter(
		company => !selectedCompanies.includes(company.id)
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={__('Display Settings', 'widget-company-directory')}>
					<SelectControl
						label={__('Display Mode', 'widget-company-directory')}
						value={displayMode}
						options={[
							{ label: __('Grid', 'widget-company-directory'), value: 'grid' },
							{ label: __('List', 'widget-company-directory'), value: 'list' },
						]}
						onChange={(value) => setAttributes({ displayMode: value })}
					/>
					<ToggleControl
						label={__('Show Rating', 'widget-company-directory')}
						checked={showRating}
						onChange={(value) => setAttributes({ showRating: value })}
					/>
					<ToggleControl
						label={__('Show Benefits', 'widget-company-directory')}
						checked={showBenefits}
						onChange={(value) => setAttributes({ showBenefits: value })}
					/>
					<ToggleControl
						label={__('Show Cons', 'widget-company-directory')}
						checked={showCons}
						onChange={(value) => setAttributes({ showCons: value })}
					/>
					<ToggleControl
						label={__('Show Free Trial Badge', 'widget-company-directory')}
						checked={showFreeTrial}
						onChange={(value) => setAttributes({ showFreeTrial: value })}
					/>
				</PanelBody>
			</InspectorControls>

			<div {...blockProps}>
				<div className="company-list-header">
					<h3>{__('Company List', 'widget-company-directory')}</h3>
					<p className="description">
						{__('Add companies below and drag to reorder them. The order you set here will be displayed on the frontend.', 'widget-company-directory')}
					</p>
				</div>

				{isLoading ? (
					<div className="company-list-loading">
						<Spinner />
						<p>{__('Loading companies...', 'widget-company-directory')}</p>
					</div>
				) : (
					<>
						<div className="company-list-add">
							<SelectControl
								label={__('Add Company', 'widget-company-directory')}
								value=""
								options={[
									{ label: __('Select a company...', 'widget-company-directory'), value: '' },
									...unselectedCompanies.map(company => ({
										label: company.title.rendered,
										value: company.id.toString(),
									})),
								]}
								onChange={handleAddCompany}
							/>
						</div>

						{selectedCompanies.length === 0 ? (
							<div className="company-list-empty">
								<p>{__('No companies selected. Add companies using the dropdown above.', 'widget-company-directory')}</p>
							</div>
						) : (
							<div className="company-list-selected">
								<h4>{__('Selected Companies', 'widget-company-directory')} ({selectedCompanies.length})</h4>
								<p className="description">{__('Drag to reorder', 'widget-company-directory')}</p>
								<DndContext collisionDetection={closestCenter} onDragEnd={handleDragEnd}>
									<SortableContext items={selectedCompanies} strategy={verticalListSortingStrategy}>
										{selectedCompanyObjects.map((company) => (
											<SortableCompanyItem
												key={company.id}
												id={company.id}
												company={company}
												onRemove={handleRemoveCompany}
											/>
										))}
									</SortableContext>
								</DndContext>
							</div>
						)}
					</>
				)}
			</div>
		</>
	);
}

/**
 * Save function - returns null for server-side rendering
 *
 * @return {null} Null for dynamic block.
 */
export function save() {
	return null;
}

