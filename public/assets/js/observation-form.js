(() => {
    const form = document.querySelector('#observation-form');
    if (!form) {
        return;
    }

    const byId = (id) => document.getElementById(id);
    const sampleBody = document.querySelector('#sample-table tbody');
    const warning = byId('context-warning');
    const warningList = byId('context-warning-list');
    const blockingSummary = byId('blocking-errors');
    const contextLoadError = byId('context-load-error');
    const syncWrap = byId('sample-count-sync-wrap');
    const syncCheckbox = byId('sample_counts_same');
    const weightCountInput = byId('weight_sample_count');
    const lengthCountInput = byId('length_sample_count');
    const samplingThresholdRaw = form.dataset.samplingWarningThreshold;
    const samplingThreshold = samplingThresholdRaw === '' ? null : Number(samplingThresholdRaw);
    let nextSampleIndex = Number(form.dataset.nextSampleIndex);
    let contextData = null;
    let contextRequest = 0;
    let contextErrorMessage = '';
    let warningAcknowledged = false;
    let warningSignature = '';
    let warningFocusTarget = null;
    let blockingErrors = [];
    let firstInvalidField = null;
    const touched = new Set();
    const initialErrors = {
        population_status: byId('population-status-error').textContent.trim(),
        population_value: byId('population-feedback').textContent.trim(),
        weight_method: byId('weight-method-error').textContent.trim(),
        length_method: byId('length-method-error').textContent.trim(),
        average_weight: byId('average-weight-error').textContent.trim(),
        average_length: byId('average-length-error').textContent.trim(),
        weight_sample_count: byId('weight-sample-error').textContent.trim(),
        length_sample_count: byId('length-sample-error').textContent.trim(),
        'weight-count': byId('weight-count-error').textContent.trim(),
        'length-count': byId('length-count-error').textContent.trim(),
        samples: byId('samples-error').textContent.trim(),
    };

    const methods = {
        weight: byId('weight_method'),
        length: byId('length_method'),
    };
    const populationStatus = byId('population_status');
    const populationInput = byId('population_value');

    function isInteger(value) {
        return /^\d+$/.test(value) && Number.isSafeInteger(Number(value));
    }

    function nonNegativeNumber(value) {
        if (value === '') {
            return null;
        }
        const number = Number(value);
        return Number.isFinite(number) && number >= 0 ? number : null;
    }

    function fieldState(fieldId, feedbackId, message, errorKey = fieldId) {
        const field = byId(fieldId);
        const feedback = byId(feedbackId);
        const displayedMessage = message || (!touched.has(errorKey) ? initialErrors[errorKey] : '') || '';
        if (field) {
            field.classList.toggle('is-invalid', displayedMessage !== '');
            field.setAttribute('aria-invalid', displayedMessage !== '' ? 'true' : 'false');
        }
        if (feedback.textContent !== displayedMessage) {
            feedback.textContent = displayedMessage;
        }
        feedback.classList.toggle('d-block', displayedMessage !== '');
        return displayedMessage;
    }

    function countFieldState(parameter, message) {
        const isDirectAverage = methods[parameter].value === 'DIRECT_AVERAGE';
        const inputId = `${parameter}_sample_count`;
        const feedbackId = isDirectAverage ? `${parameter}-sample-error` : `${parameter}-count-error`;
        const errorKey = isDirectAverage ? inputId : `${parameter}-count`;
        if (isDirectAverage) {
            return fieldState(inputId, feedbackId, message, errorKey);
        }

        const feedback = byId(feedbackId);
        const displayedMessage = message || (!touched.has(errorKey) ? initialErrors[errorKey] : '') || '';
        if (feedback.textContent !== displayedMessage) {
            feedback.textContent = displayedMessage;
        }
        feedback.classList.toggle('d-block', displayedMessage !== '');
        byId(`${parameter}-count`).classList.toggle('text-danger', displayedMessage !== '');
        return displayedMessage;
    }

    function setPopulationValidation() {
        const status = populationStatus.value;
        const raw = populationInput.value.trim();
        let message = '';

        if (['MEASURED_POSITIVE', 'MEASURED_ZERO'].includes(status)) {
            if (!isInteger(raw)) {
                message = 'Populasi terukur wajib berupa bilangan bulat nol atau lebih.';
            } else if (status === 'MEASURED_ZERO' && Number(raw) !== 0) {
                message = 'Status populasi terukur nol harus memakai nilai 0.';
            } else if (status === 'MEASURED_POSITIVE' && Number(raw) < 1) {
                message = 'Status populasi positif harus memakai nilai lebih besar dari 0.';
            }
        } else if (raw !== '') {
            message = 'Kosongkan jumlah populasi jika belum diukur atau tidak tersedia.';
        }

        return fieldState('population_value', 'population-feedback', message);
    }

    function setPopulationStatusValidation() {
        const validStatuses = ['MEASURED_POSITIVE', 'MEASURED_ZERO', 'NOT_MEASURED', 'UNAVAILABLE'];
        const message = validStatuses.includes(populationStatus.value)
            ? ''
            : 'Pilih status populasi yang valid.';
        const displayedMessage = message
            || (!touched.has('population_status') ? initialErrors.population_status : '')
            || '';
        populationStatus.classList.toggle('is-invalid', displayedMessage !== '');
        populationStatus.setAttribute('aria-invalid', displayedMessage !== '' ? 'true' : 'false');
        const feedback = byId('population-status-error');
        if (feedback.textContent !== displayedMessage) {
            feedback.textContent = displayedMessage;
        }
        feedback.classList.toggle('d-block', displayedMessage !== '');
        return displayedMessage;
    }

    function sampleValues(parameter) {
        const selector = parameter === 'weight' ? '.sample-weight' : '.sample-length';
        const values = [];
        let hasInvalid = false;

        sampleBody.querySelectorAll(selector).forEach((input) => {
            const raw = input.value.trim();
            const value = nonNegativeNumber(raw);
            const invalid = raw !== '' && value === null;
            input.classList.toggle('is-invalid', invalid);
            input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
            if (invalid) {
                hasInvalid = true;
            } else if (raw !== '') {
                values.push(value);
            }
        });

        return { values, hasInvalid };
    }

    function sampleCount(parameter) {
        const method = methods[parameter].value;
        if (method === 'DIRECT_AVERAGE') {
            const raw = byId(`${parameter}_sample_count`).value.trim();
            return isInteger(raw) ? Number(raw) : null;
        }
        if (method === 'INDIVIDUAL') {
            return sampleValues(parameter).values.length;
        }
        return null;
    }

    function currentAverage(parameter) {
        const method = methods[parameter].value;
        if (method === 'DIRECT_AVERAGE') {
            return nonNegativeNumber(byId(`average_${parameter}`).value.trim());
        }
        if (method === 'INDIVIDUAL') {
            const values = sampleValues(parameter).values;
            return values.length > 0 ? values.reduce((total, value) => total + value, 0) / values.length : null;
        }
        return null;
    }

    function formatNumber(value, fractionDigits = 1) {
        return Number(value).toLocaleString('id-ID', {
            minimumFractionDigits: fractionDigits,
            maximumFractionDigits: fractionDigits,
        });
    }

    function countDescription(parameter, count, population) {
        const output = byId(`${parameter}-count`);
        const label = parameter === 'weight' ? 'berat' : 'panjang';
        const method = methods[parameter].value;

        if (method === 'NOT_AVAILABLE') {
            output.textContent = 'Pengukuran tidak tersedia; jumlah sampel tidak berlaku.';
            return;
        }

        const source = method === 'INDIVIDUAL' ? 'dihitung dari nilai valid' : 'dimasukkan peneliti';
        if (count === null) {
            output.textContent = `Jumlah sampel ${label} ${source}; masukkan bilangan bulat positif.`;
            return;
        }

        let description = `Jumlah sampel ${label} ${source}: ${count}.`;
        if (population !== null && population > 0) {
            description += ` ${count} dari ${population} ekor (${formatNumber(count / population * 100)}%).`;
        } else if (population === null) {
            const status = populationStatus.value;
            const reason = status === 'NOT_MEASURED'
                ? 'populasi belum diukur'
                : (status === 'UNAVAILABLE' ? 'populasi tidak tersedia' : 'jumlah populasi belum valid');
            description += ` Proporsi belum dapat dihitung karena ${reason}.`;
        }
        if (output.textContent !== description) {
            output.textContent = description;
        }
    }

    function updateFieldVisibility() {
        const weightMethod = methods.weight.value;
        const lengthMethod = methods.length.value;
        populationInput.required = ['MEASURED_POSITIVE', 'MEASURED_ZERO'].includes(populationStatus.value);
        document.querySelectorAll('.direct-fields').forEach((group) => {
            const parameter = group.dataset.parameter;
            const enabled = methods[parameter].value === 'DIRECT_AVERAGE';
            const hasRetainedValues = [...group.querySelectorAll('input')]
                .some((input) => input.value.trim() !== '');
            group.classList.toggle('d-none', !enabled && !hasRetainedValues);
            group.querySelectorAll('input').forEach((input) => {
                input.required = enabled;
            });
        });

        const hasRetainedSamples = [...sampleBody.querySelectorAll('tr')].some((row) => (
            (weightMethod !== 'INDIVIDUAL' && row.querySelector('.sample-weight').value.trim() !== '')
            || (lengthMethod !== 'INDIVIDUAL' && row.querySelector('.sample-length').value.trim() !== '')
        ));
        document.querySelector('#samples-card').classList.toggle(
            'd-none',
            weightMethod !== 'INDIVIDUAL' && lengthMethod !== 'INDIVIDUAL' && !hasRetainedSamples
        );

        const canSynchronize = weightMethod === 'DIRECT_AVERAGE' && lengthMethod === 'DIRECT_AVERAGE';
        syncWrap.classList.toggle('d-none', !canSynchronize);
        if (!canSynchronize) {
            syncCheckbox.checked = false;
        }
        lengthCountInput.readOnly = canSynchronize && syncCheckbox.checked;
        lengthCountInput.setAttribute('aria-readonly', String(lengthCountInput.readOnly));
        if (canSynchronize && syncCheckbox.checked) {
            lengthCountInput.value = weightCountInput.value;
        }
    }

    function contextWarnings() {
        const messages = [];
        let focusTarget = null;
        if (!contextData) {
            return { messages, focusTarget };
        }
        if (contextData.duplicate) {
            messages.push('Sudah ada observasi aktif untuk reaktor dan tanggal ini. Periksa apakah pencatatan duplikat memang disengaja.');
            focusTarget ??= byId('actual_observation_date');
        }
        if (contextData.expected_date && contextData.days_from_expected !== 0) {
            const deviation = Number(contextData.days_from_expected);
            const difference = deviation > 0 ? `${deviation} hari setelah` : `${Math.abs(deviation)} hari sebelum`;
            messages.push(`Tanggal aktual berbeda dari acuan 7 hari setelah observasi sebelumnya. Acuan: ${contextData.expected_date}; tanggal ini ${difference} acuan tersebut. Ini pengingat, bukan jadwal wajib.`);
            focusTarget ??= byId('actual_observation_date');
        }

        const previous = contextData.previous;
        if (!previous) {
            return { messages, focusTarget };
        }

        const currentPopulation = ['MEASURED_POSITIVE', 'MEASURED_ZERO'].includes(populationStatus.value)
            && isInteger(populationInput.value.trim())
            ? Number(populationInput.value)
            : null;
        const previousPopulation = previous.population_value === null ? null : Number(previous.population_value);
        if (currentPopulation !== null && previousPopulation !== null && currentPopulation !== previousPopulation) {
            messages.push(`Populasi saat ini (${currentPopulation}) berbeda dari catatan ${previous.actual_observation_date} (${previousPopulation}). Pastikan sesuai hasil pengamatan.`);
            focusTarget ??= populationInput;
        }

        [
            ['weight', 'average_weight', 'rata-rata berat'],
            ['length', 'average_length', 'rata-rata panjang'],
        ].forEach(([parameter, previousField, label]) => {
            const current = currentAverage(parameter);
            const previousValue = previous[previousField] === null ? null : Number(previous[previousField]);
            if (current !== null && previousValue !== null && current !== previousValue) {
                messages.push(`Nilai ${label} berbeda dari catatan ${previous.actual_observation_date}. Periksa konsistensi pencatatan; sistem tidak menilai kewajaran biologis.`);
                focusTarget ??= parameter === 'weight' ? byId('average_weight') : byId('average_length');
            }
        });

        return { messages, focusTarget };
    }

    function renderWarnings(messages, target) {
        const uniqueMessages = [...new Set(messages)];
        const signature = JSON.stringify(uniqueMessages);
        if (signature !== warningSignature) {
            warningSignature = signature;
            warningAcknowledged = false;
            warningList.replaceChildren();
            uniqueMessages.forEach((message) => {
                const item = document.createElement('li');
                item.textContent = message;
                warningList.appendChild(item);
            });
        }
        warningFocusTarget = target;
        warning.classList.toggle('d-none', uniqueMessages.length === 0);
    }

    function updateFeedback() {
        blockingErrors = [];
        firstInvalidField = null;
        warningFocusTarget = null;
        const warningMessages = [];
        const populationRaw = populationInput.value.trim();
        const populationKnown = ['MEASURED_POSITIVE', 'MEASURED_ZERO'].includes(populationStatus.value)
            && isInteger(populationRaw);
        const population = populationKnown ? Number(populationRaw) : null;
        const populationStatusError = setPopulationStatusValidation();
        const populationError = setPopulationValidation();

        if (populationStatusError) {
            blockingErrors.push(populationStatusError);
            firstInvalidField = populationStatus;
        }
        if (populationError) {
            blockingErrors.push(populationError);
            firstInvalidField ??= populationInput;
        }

        [['weight', 'berat'], ['length', 'panjang']].forEach(([parameter, label]) => {
            const method = methods[parameter].value;
            const averageInput = byId(`average_${parameter}`);
            const countInput = byId(`${parameter}_sample_count`);
            const averageRaw = averageInput.value.trim();
            const countRaw = countInput.value.trim();
            let methodError = '';
            let averageError = '';
            let countError = '';
            let count = sampleCount(parameter);

            if (!['INDIVIDUAL', 'DIRECT_AVERAGE', 'NOT_AVAILABLE'].includes(method)) {
                methodError = 'Pilih metode pengukuran yang valid.';
            } else if (method === 'DIRECT_AVERAGE') {
                if (nonNegativeNumber(averageRaw) === null) {
                    averageError = 'Nilai rata-rata langsung wajib diisi dengan angka nol atau lebih.';
                }
                if (countRaw === '' || !isInteger(countRaw) || Number(countRaw) < 1) {
                    countError = 'Jumlah sampel wajib berupa bilangan bulat positif.';
                    count = null;
                }
            } else if (averageRaw !== '' || countRaw !== '') {
                methodError = `Kosongkan nilai rata-rata dan jumlah sampel ${label} jika metode bukan Rata-rata langsung.`;
            }

            if (method === 'INDIVIDUAL') {
                const values = sampleValues(parameter);
                if (values.hasInvalid) {
                    countError = `Nilai ${label} individual harus numerik dan tidak negatif.`;
                } else if (count === 0) {
                    countError = `Metode Individual memerlukan minimal satu nilai ${label} sampel.`;
                }
            } else {
                const values = sampleValues(parameter);
                if (values.values.length > 0 || values.hasInvalid) {
                    methodError = `Kosongkan nilai sampel ${label} jika metode Individual tidak dipilih.`;
                }
            }

            if (!methodError && count !== null && population !== null && count > population) {
                countError = `Jumlah sampel ${label} (${count} ekor) tidak boleh melebihi jumlah populasi (${population} ekor). Silakan periksa kembali data.`;
            }

            fieldState(`${parameter}_method`, `${parameter}-method-error`, methodError);
            fieldState(`average_${parameter}`, `average-${parameter}-error`, averageError);
            const countFieldError = countFieldState(parameter, countError);
            if (methodError) {
                blockingErrors.push(methodError);
                firstInvalidField ??= methods[parameter];
            }
            if (averageError) {
                blockingErrors.push(averageError);
                firstInvalidField ??= averageInput;
            }
            if (countFieldError) {
                blockingErrors.push(countFieldError);
                firstInvalidField ??= method === 'DIRECT_AVERAGE' ? countInput : sampleBody.querySelector(parameter === 'weight' ? '.sample-weight' : '.sample-length');
            }

            countDescription(parameter, count, population);
            if (count !== null && count > 0 && population !== null && population > 0
                && samplingThreshold !== null && count / population * 100 >= samplingThreshold) {
                warningMessages.push(`Jumlah sampel cukup besar dibandingkan populasi. ${label[0].toUpperCase() + label.slice(1)}: ${count} dari ${population} ekor (${formatNumber(count / population * 100)}%), melewati ambang perangkat lunak ${formatNumber(samplingThreshold, 2)}%. Ambang ini bukan batas metodologi.`);
                warningFocusTarget ??= method === 'DIRECT_AVERAGE' ? countInput : sampleBody.querySelector(parameter === 'weight' ? '.sample-weight' : '.sample-length');
            }
        });

        let sampleRowError = '';
        let sampleCodeTarget = null;
        const seenCodes = new Set();
        sampleBody.querySelectorAll('tr').forEach((row) => {
            const weightValue = row.querySelector('.sample-weight').value.trim();
            const lengthValue = row.querySelector('.sample-length').value.trim();
            const hasMeasurement = (methods.weight.value === 'INDIVIDUAL' && weightValue !== '')
                || (methods.length.value === 'INDIVIDUAL' && lengthValue !== '');
            if (!hasMeasurement) {
                return;
            }
            const codeInput = row.querySelector('.sample-code');
            const code = codeInput.value.trim().toLocaleLowerCase();
            const codeError = code === ''
                ? 'Kode sampel wajib diisi untuk setiap pengukuran individual.'
                : (seenCodes.has(code) ? 'Kode sampel harus unik dalam satu observasi.' : '');
            codeInput.classList.toggle('is-invalid', codeError !== '');
            codeInput.setAttribute('aria-invalid', codeError !== '' ? 'true' : 'false');
            if (codeError !== '' && sampleRowError === '') {
                sampleRowError = codeError;
                sampleCodeTarget = codeInput;
            }
            if (code !== '') {
                seenCodes.add(code);
            }
        });
        const sampleFeedback = byId('samples-error');
        const displayedSampleError = sampleRowError || (!touched.has('samples') ? initialErrors.samples : '') || '';
        if (sampleFeedback.textContent !== displayedSampleError) {
            sampleFeedback.textContent = displayedSampleError;
        }
        sampleFeedback.classList.toggle('d-block', displayedSampleError !== '');
        if (sampleRowError) {
            blockingErrors.push(sampleRowError);
            firstInvalidField ??= sampleCodeTarget;
        }

        const weightCount = sampleCount('weight');
        const lengthCount = sampleCount('length');
        if (weightCount !== null && lengthCount !== null && weightCount !== lengthCount) {
            warningMessages.push(`Jumlah sampel berat (${weightCount}) dan panjang (${lengthCount}) berbeda. Pastikan perbedaan ini sesuai metode pengukuran; kedua jumlah tetap independen.`);
            warningFocusTarget ??= byId('weight_method');
        }

        const contextual = contextWarnings();
        warningMessages.push(...contextual.messages);
        renderWarnings(warningMessages, contextual.focusTarget || warningFocusTarget);

        const contextInfo = byId('date-context');
        if (contextData && contextData.previous && contextData.expected_date) {
            contextInfo.textContent = `Observasi sebelumnya: ${contextData.previous.actual_observation_date}. Acuan pengingat tujuh hari: ${contextData.expected_date}; tanggal aktual tetap ditentukan peneliti.`;
        } else if (contextData) {
            contextInfo.textContent = 'Belum ada observasi aktif sebelumnya untuk reaktor ini.';
        } else {
            contextInfo.textContent = '';
        }

        const contextErrorText = contextErrorMessage;
        contextLoadError.textContent = contextErrorText;
        contextLoadError.classList.toggle('d-none', contextErrorText === '');

        blockingSummary.classList.toggle('d-none', blockingErrors.length === 0);
        blockingSummary.textContent = blockingErrors.length > 0
            ? [...new Set(blockingErrors)].join(' ')
            : 'Perbaiki nilai yang ditandai sebelum menyimpan observasi.';
    }

    async function loadContext() {
        const requestId = ++contextRequest;
        const reactorId = byId('reactor_id').value;
        const actualDate = byId('actual_observation_date').value;
        contextData = null;
        contextErrorMessage = '';

        if (reactorId === '' || !actualDate) {
            updateFeedback();
            return;
        }

        const url = new URL(form.dataset.contextUrl, window.location.origin);
        url.searchParams.set('reactor_id', reactorId);
        url.searchParams.set('actual_observation_date', actualDate);
        if (form.dataset.observationId) {
            url.searchParams.set('exclude_id', form.dataset.observationId);
        }

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(`Pemeriksaan konteks gagal (HTTP ${response.status}).`);
            }
            const result = await response.json();
            if (requestId !== contextRequest) {
                return;
            }
            contextData = result;
        } catch (error) {
            if (requestId !== contextRequest) {
                return;
            }
            console.error('Pemeriksaan konteks observasi gagal:', error);
            contextErrorMessage = 'Pemeriksaan konteks tidak tersedia. Nilai tetap divalidasi server; periksa tanggal dan catatan sebelumnya secara manual.';
        }
        updateFeedback();
    }

    function markTouched(target) {
        if (target.id) {
            touched.add(target.id);
        }
        if (target.matches('.sample-weight, .sample-length, .sample-code')) {
            touched.add('samples');
        }
    }

    function changedInput(target) {
        markTouched(target);
        warningAcknowledged = false;
        if (target === weightCountInput && syncCheckbox.checked) {
            lengthCountInput.value = weightCountInput.value;
            touched.add('length_sample_count');
        }
        updateFieldVisibility();
        updateFeedback();
    }

    document.querySelectorAll('.direct-fields input').forEach((input) => {
        input.disabled = false;
    });

    byId('add-sample').addEventListener('click', () => {
        const row = document.createElement('tr');
        row.innerHTML = `<td><input class="form-control sample-code" name="samples[${nextSampleIndex}][sample_code]" maxlength="100" aria-label="Kode sampel"></td>
            <td><input class="form-control sample-weight" name="samples[${nextSampleIndex}][individual_weight]" type="number" min="0" step="any" aria-label="Berat individual"></td>
            <td><input class="form-control sample-length" name="samples[${nextSampleIndex}][individual_length]" type="number" min="0" step="any" aria-label="Panjang individual"></td>
            <td><button class="btn btn-sm btn-outline-danger remove-sample" type="button" aria-label="Hapus baris">Hapus</button></td>`;
        sampleBody.appendChild(row);
        nextSampleIndex += 1;
        touched.add('samples');
        updateFieldVisibility();
        updateFeedback();
    });

    sampleBody.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-sample');
        if (removeButton) {
            removeButton.closest('tr').remove();
            touched.add('samples');
            warningAcknowledged = false;
            updateFeedback();
        }
    });

    form.addEventListener('input', (event) => {
        if (event.target.matches('#notes, #correction_reason')) {
            return;
        }
        changedInput(event.target);
    });
    form.addEventListener('change', (event) => {
        markTouched(event.target);
        if (event.target.matches('#reactor_id, #actual_observation_date')) {
            warningAcknowledged = false;
            loadContext();
            return;
        }
        if (event.target.matches('.measurement-method')) {
            warningAcknowledged = false;
        }
        updateFieldVisibility();
        updateFeedback();
    });

    syncCheckbox.addEventListener('change', () => {
        touched.add('weight_sample_count');
        touched.add('length_sample_count');
        warningAcknowledged = false;
        if (syncCheckbox.checked) {
            lengthCountInput.value = weightCountInput.value;
        }
        updateFieldVisibility();
        updateFeedback();
    });

    byId('review-context').addEventListener('click', () => {
        if (warningFocusTarget) {
            warningFocusTarget.focus();
        }
    });
    byId('continue-context').addEventListener('click', () => {
        warningAcknowledged = true;
        form.requestSubmit();
    });

    form.addEventListener('submit', (event) => {
        updateFeedback();
        if (blockingErrors.length > 0) {
            event.preventDefault();
            blockingSummary.classList.remove('d-none');
            blockingSummary.focus();
            firstInvalidField?.focus();
            return;
        }
        if (!warning.classList.contains('d-none') && !warningAcknowledged) {
            event.preventDefault();
            warning.focus();
        }
    });

    updateFieldVisibility();
    updateFeedback();
    loadContext();
})();
