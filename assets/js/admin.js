/**
 * FX Dummy Post Generator admin scripts.
 */
( function () {
	const select = document.getElementById( 'fx_dpg_source_page_id' );
	const countInput = document.getElementById( 'fx_dpg_post_count' );
	const minusBtn = document.querySelector( '.fx-dpg-count-minus' );
	const plusBtn = document.querySelector( '.fx-dpg-count-plus' );
	const generateLabel = document.querySelector( '.fx-dpg-generate-btn__label' );
	const summarySource = document.querySelector( '.fx-dpg-summary-source' );
	const summaryCount = document.querySelector( '.fx-dpg-summary-count' );
	const summaryTime = document.querySelector( '.fx-dpg-summary-time' );
	const noticeDismiss = document.querySelector( '.fx-dpg-notice__dismiss' );
	const notice = document.querySelector( '.fx-dpg-notice' );
	const generateForm = document.querySelector( '.fx-dpg-form' );
	const generateBtn = document.querySelector( '.fx-dpg-generate-btn' );
	const deleteForm = document.querySelector( '.fx-dpg-delete__form' );
	const deleteBtn = document.querySelector( '.fx-dpg-delete__btn' );

	const maxPosts = countInput ? parseInt( countInput.getAttribute( 'max' ), 10 ) : 100;
	let choicesInstance = null;
	let isSubmitting = false;

	if ( noticeDismiss && notice ) {
		noticeDismiss.addEventListener( 'click', function () {
			notice.remove();
		} );
	}

	if ( generateForm && generateBtn ) {
		generateForm.addEventListener( 'submit', function ( event ) {
			if ( isSubmitting ) {
				event.preventDefault();
				return;
			}

			isSubmitting = true;
			generateBtn.classList.add( 'is-loading' );
			generateBtn.setAttribute( 'aria-busy', 'true' );

			if ( generateLabel ) {
				generateLabel.textContent = fxDpgAdmin.generating;
			}
		} );
	}

	if ( deleteForm && deleteBtn ) {
		deleteForm.addEventListener( 'submit', function ( event ) {
			if ( isSubmitting ) {
				event.preventDefault();
				return;
			}

			isSubmitting = true;
			deleteBtn.classList.add( 'is-loading' );
			deleteBtn.setAttribute( 'aria-busy', 'true' );
			deleteBtn.textContent = fxDpgAdmin.deleting;
		} );
	}

	( function initMediaPicker() {
		const wrapper = document.querySelector( '.fx-dpg-media' );

		if ( ! wrapper || 'undefined' === typeof wp || ! wp.media ) {
			return;
		}

		const input = wrapper.querySelector( '#fx_dpg_placeholder_image_id' );
		const image = wrapper.querySelector( '.fx-dpg-media__image' );
		const selectBtn = wrapper.querySelector( '.fx-dpg-media__select' );
		const selectLabel = wrapper.querySelector( '.fx-dpg-media__select-label' );
		const removeBtn = wrapper.querySelector( '.fx-dpg-media__remove' );
		let frame = null;

		function showImage( url ) {
			if ( image ) {
				image.src = url;
				image.removeAttribute( 'hidden' );
			}

			wrapper.classList.add( 'has-image' );

			if ( removeBtn ) {
				removeBtn.removeAttribute( 'hidden' );
			}

			if ( selectLabel ) {
				selectLabel.textContent = fxDpgAdmin.changeImage;
			}
		}

		function clearImage() {
			if ( input ) {
				input.value = '';
			}

			if ( image ) {
				image.setAttribute( 'hidden', 'hidden' );
				image.src = '';
			}

			wrapper.classList.remove( 'has-image' );

			if ( removeBtn ) {
				removeBtn.setAttribute( 'hidden', 'hidden' );
			}

			if ( selectLabel ) {
				selectLabel.textContent = fxDpgAdmin.selectImage;
			}
		}

		if ( selectBtn ) {
			selectBtn.addEventListener( 'click', function () {
				if ( frame ) {
					frame.open();
					return;
				}

				frame = wp.media( {
					title: fxDpgAdmin.mediaTitle,
					button: { text: fxDpgAdmin.mediaButton },
					library: { type: 'image' },
					multiple: false,
				} );

				frame.on( 'select', function () {
					const attachment = frame
						.state()
						.get( 'selection' )
						.first()
						.toJSON();

					if ( input ) {
						input.value = String( attachment.id );
					}

					const sizes = attachment.sizes || {};
					const preview =
						( sizes.medium && sizes.medium.url ) ||
						( sizes.full && sizes.full.url ) ||
						attachment.url;

					showImage( preview );
				} );

				frame.open();
			} );
		}

		if ( removeBtn ) {
			removeBtn.addEventListener( 'click', clearImage );
		}
	} )();

	function getSelectedSourceLabel() {
		if ( ! select ) {
			return fxDpgAdmin.noneSelected;
		}

		const option = select.options[ select.selectedIndex ];

		if ( ! option || '0' === option.value ) {
			return fxDpgAdmin.noneSelected;
		}

		return option.textContent.trim();
	}

	function getPostCount() {
		if ( ! countInput ) {
			return 1;
		}

		const value = parseInt( countInput.value, 10 );

		if ( Number.isNaN( value ) || value < 1 ) {
			return 1;
		}

		return Math.min( value, maxPosts );
	}

	function getEstimatedTimeLabel( count ) {
		const seconds = Math.max( 1, Math.ceil( count / 4 ) );

		if ( 1 === seconds ) {
			return fxDpgAdmin.estimatedSecond;
		}

		return fxDpgAdmin.estimatedSeconds.replace( '%d', String( seconds ) );
	}

	function updateSummary() {
		const count = getPostCount();

		if ( countInput ) {
			countInput.value = String( count );
		}

		if ( generateLabel ) {
			generateLabel.textContent =
				1 === count
					? fxDpgAdmin.generateSingle
					: fxDpgAdmin.generateMultiple.replace( '%d', String( count ) );
		}

		if ( summarySource ) {
			summarySource.textContent = getSelectedSourceLabel();
		}

		if ( summaryCount ) {
			summaryCount.textContent = String( count );
		}

		if ( summaryTime ) {
			summaryTime.textContent = getEstimatedTimeLabel( count );
		}
	}

	function setCount( nextCount ) {
		if ( ! countInput ) {
			return;
		}

		const clamped = Math.max( 1, Math.min( maxPosts, nextCount ) );
		countInput.value = String( clamped );
		updateSummary();
	}

	if ( minusBtn ) {
		minusBtn.addEventListener( 'click', function () {
			setCount( getPostCount() - 1 );
		} );
	}

	if ( plusBtn ) {
		plusBtn.addEventListener( 'click', function () {
			setCount( getPostCount() + 1 );
		} );
	}

	if ( select && 'undefined' !== typeof Choices ) {
		const placeholderOption = select.querySelector( 'option[value="0"]' );

		choicesInstance = new Choices( select, {
			searchEnabled: true,
			shouldSort: true,
			itemSelectText: '',
			searchPlaceholderValue: fxDpgAdmin.searchPlaceholder,
			placeholder: true,
			placeholderValue: placeholderOption
				? placeholderOption.textContent
				: '',
		} );

		select.addEventListener( 'change', updateSummary );
		select.addEventListener( 'addItem', updateSummary );
	}

	updateSummary();
} )();
