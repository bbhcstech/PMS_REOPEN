document.addEventListener('DOMContentLoaded', function () {
        const clockInForm = document.getElementById('employeeClockInForm');
        const formDataset = clockInForm?.dataset || {};
        const officeLocation = {
            lat: formDataset.officeLat !== undefined && formDataset.officeLat !== '' ? Number(formDataset.officeLat) : null,
            lng: formDataset.officeLng !== undefined && formDataset.officeLng !== '' ? Number(formDataset.officeLng) : null,
            radius: Number(formDataset.officeRadius) || 100,
            address: formDataset.officeAddress || 'Company Office'
        };
        const isWfhUser = formDataset.userWfh === '1';

        const clockInButton = document.getElementById('employeeClockInButton');
        const requirementStatus = document.getElementById('clockRequirementStatus');
        const modal = document.getElementById('clockCameraModal');
        const video = document.getElementById('clockCameraVideo');
        const canvas = document.getElementById('clockCameraCanvas');
        const photo = document.getElementById('clockCameraPhoto');
        const preview = document.getElementById('clockCameraPreview');
        const closeCamera = document.getElementById('clockCameraClose');
        const flipCamera = document.getElementById('clockCameraFlip');
        const captureCamera = document.getElementById('clockCameraCapture');
        const retakeCamera = document.getElementById('clockCameraRetake');
        const useCamera = document.getElementById('clockCameraUse');
        const latitudeInput = document.getElementById('clockInLatitude');
        const longitudeInput = document.getElementById('clockInLongitude');
        const accuracyInput = document.getElementById('clockInAccuracy');
        const addressInput = document.getElementById('clockInAddress');
        const selfieInput = document.getElementById('clockInSelfie');
        const timezoneInput = document.getElementById('clockInTimezone');
        let cameraStream = null;
        let cameraFacingMode = 'user';
        let capturedSelfie = '';
        let canSubmitClockIn = false;

        const setClockStatus = (message, type = 'info') => {
            if (!requirementStatus) {
                return;
            }

            const icon = type === 'success' ? 'bx-check-circle' : (type === 'error' ? 'bx-error-circle' : 'bx-info-circle');
            const className = type === 'error' ? 'clock-status-line is-error' : 'clock-status-line';
            const line = document.createElement('div');
            line.className = className;
            const statusIcon = document.createElement('i');
            statusIcon.className = `bx ${icon}`;
            const text = document.createElement('span');
            text.textContent = message;
            line.append(statusIcon, text);
            requirementStatus.replaceChildren(line);
        };

        const stopCamera = () => {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }
        };

        const startCamera = async () => {
            stopCamera();
            capturedSelfie = '';
            preview?.classList.remove('has-photo');
            if (photo) {
                photo.removeAttribute('src');
                photo.style.display = 'none';
            }
            if (video) {
                video.style.display = 'block';
                video.style.transform = cameraFacingMode === 'user' ? 'scaleX(-1)' : 'scaleX(1)';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }

            const constraintsList = [
                { video: { facingMode: { exact: cameraFacingMode }, width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false },
                { video: { facingMode: cameraFacingMode, width: { ideal: 1280 }, height: { ideal: 960 } }, audio: false },
                { video: { facingMode: cameraFacingMode }, audio: false },
                { video: true, audio: false }
            ];

            let stream = null;
            for (const constraints of constraintsList) {
                try {
                    stream = await window.PMSClockCapture.camera(constraints, () => modal?.classList.contains('is-open'));
                    if (stream) break;
                } catch (e) {
                    if (['NotAllowedError', 'SecurityError', 'NotReadableError', 'TimeoutError', 'Error'].includes(e.name)) throw e;
                    // Retry only a different camera constraint.
                }
            }

            if (!stream) {
                throw new Error('Unable to access camera');
            }

            cameraStream = stream;
            if (video) {
                video.srcObject = cameraStream;
                try {
                    await window.PMSClockCapture.play(video);
                } catch (e) {}
            }
        };

        const openCamera = async () => {
            if (!modal) {
                return;
            }

            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            await startCamera();
        };

        const closeCameraModal = () => {
            stopCamera();
            modal?.classList.remove('is-open');
            modal?.setAttribute('aria-hidden', 'true');
            preview?.classList.remove('has-photo');
            if (photo) {
                photo.removeAttribute('src');
                photo.style.display = 'none';
            }
            if (video) {
                video.style.display = 'block';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }
        };

        const requestLocation = () => window.PMSClockCapture.location();

        const compactAddress = address => {
            if (!address || typeof address !== 'object') {
                return '';
            }

            const parts = [
                address.road,
                address.neighbourhood || address.suburb || address.quarter,
                address.city || address.town || address.village || address.municipality,
                address.county || address.state_district,
                address.state,
                address.postcode
            ];

            return [...new Set(parts.filter(Boolean))]
                .join(', ')
                .slice(0, 180);
        };

        const reverseGeocodeLocation = async (lat, lng) => {
            const url = new URL('https://nominatim.openstreetmap.org/reverse');
            url.searchParams.set('format', 'jsonv2');
            url.searchParams.set('lat', lat);
            url.searchParams.set('lon', lng);
            url.searchParams.set('zoom', '18');
            url.searchParams.set('addressdetails', '1');

            const data = await window.PMSClockCapture.json(url.toString(), {
                headers: {
                    'Accept': 'application/json'
                }
            });
            return compactAddress(data.address) || (data.display_name || '').slice(0, 180);
        };



        if (clockInForm) {
            clockInForm.addEventListener('submit', async event => {
                if (canSubmitClockIn) {
                    return;
                }

                event.preventDefault();

                try {
                    const preCheck = window.PMSClockCapture.checkClockLocation(officeLocation, isWfhUser, { latitude: officeLocation.lat, longitude: officeLocation.lng });
                    if (!isWfhUser && (officeLocation.lat === null || officeLocation.lng === null || !Number.isFinite(officeLocation.lat) || !Number.isFinite(officeLocation.lng))) {
                        setClockStatus(preCheck.message, 'error');
                        return;
                    }

                    clockInButton.disabled = true;
                    if (useCamera) useCamera.disabled = true;
                    let locationRejected = false;
                    const cameraReady = openCamera();
                    cameraReady.catch(error => {
                        if (locationRejected) return;
                        closeCameraModal();
                        setClockStatus(window.PMSClockCapture.cameraError(error), 'error');
                    });
                    setClockStatus('Detecting location...', 'info');

                    let currentLat = null;
                    let currentLng = null;
                    let positionAccuracy = 0;
                    let locationLabel = isWfhUser ? 'Work From Home' : (officeLocation.address || 'Company Office');
                    let coords = null;

                    try {
                        const position = await requestLocation();
                        coords = position.coords;
                        currentLat = coords.latitude;
                        currentLng = coords.longitude;
                        positionAccuracy = Math.round(coords.accuracy || 0);
                    } catch (locErr) {
                        console.warn('Geolocation permission error or unavailable:', locErr);
                    }

                    const geoCheck = window.PMSClockCapture.checkClockLocation(officeLocation, isWfhUser, coords);
                    if (!geoCheck.allowed) {
                        locationRejected = true;
                        closeCameraModal();
                        selfieInput.value = '';
                        canSubmitClockIn = false;
                        setClockStatus(geoCheck.message, 'error');
                        return;
                    }

                    if (coords) {
                        const distText = geoCheck.distance !== null ? ` (${geoCheck.distance.toFixed(1)}m from office)` : '';
                        const coordinateLabel = `${currentLat.toFixed(8)}, ${currentLng.toFixed(8)}${distText}`;
                        try {
                            const placeName = await reverseGeocodeLocation(currentLat, currentLng);
                            locationLabel = placeName ? `${placeName} | ${coordinateLabel}` : `Current location: ${coordinateLabel}`;
                        } catch (lookupError) {
                            locationLabel = `Current location: ${coordinateLabel}`;
                        }
                        latitudeInput.value = currentLat.toFixed(8);
                        longitudeInput.value = currentLng.toFixed(8);
                        accuracyInput.value = positionAccuracy;
                    } else {
                        latitudeInput.value = '';
                        longitudeInput.value = '';
                        accuracyInput.value = '';
                    }
                    addressInput.value = locationLabel;

                    // 2. Open the camera; permission errors must not clock in
                    try {
                        setClockStatus('Opening camera for selfie photo...', 'info');
                        await cameraReady; if (useCamera) useCamera.disabled = false;
                    } catch (camErr) {
                        console.warn('Camera permission error or unavailable:', camErr);
                        closeCameraModal();
                        setClockStatus(window.PMSClockCapture.cameraError(camErr), 'error');
                        selfieInput.value = '';
                        canSubmitClockIn = false;
                    }
                } catch (error) {
                    console.error('Clock in error:', error);
                    selfieInput.value = '';
                    canSubmitClockIn = false;
                    setClockStatus('Camera access and a captured photo are required to clock in.', 'error');
                } finally {
                    clockInButton.disabled = false;
                }
            });
        }

        closeCamera?.addEventListener('click', closeCameraModal);

        flipCamera?.addEventListener('click', async () => {
            cameraFacingMode = cameraFacingMode === 'user' ? 'environment' : 'user';
            try {
                await startCamera();
            } catch (error) {
                cameraFacingMode = cameraFacingMode === 'user' ? 'environment' : 'user';
                setClockStatus('Camera flip failed. Switched to primary camera.', 'error');
            }
        });

        captureCamera?.addEventListener('click', () => {
            if (!video || !canvas || !photo) {
                return;
            }

            const width = video.videoWidth || 960;
            const height = video.videoHeight || 720;
            canvas.width = width;
            canvas.height = height;

            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, width, height);

            if (cameraFacingMode === 'user') {
                ctx.translate(width, 0);
                ctx.scale(-1, 1);
            }

            ctx.drawImage(video, 0, 0, width, height);
            capturedSelfie = canvas.toDataURL('image/jpeg', 0.92);
            photo.src = capturedSelfie;
            preview?.classList.add('has-photo');
            if (video) {
                video.style.display = 'none';
            }
            if (photo) {
                photo.style.display = 'block';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }
        });

        retakeCamera?.addEventListener('click', () => {
            capturedSelfie = '';
            if (photo) {
                photo.removeAttribute('src');
                photo.style.display = 'none';
            }
            if (video) {
                video.style.display = 'block';
            }
            if (canvas) {
                canvas.style.display = 'none';
            }
            preview?.classList.remove('has-photo');
        });



        const clockOutForm = document.getElementById('employeeClockOutForm');
        let clockAction = 'in';
        let openingClockOutCamera = false;
        clockOutForm?.addEventListener('submit', async event => {
            event.preventDefault();
            if (openingClockOutCamera) return;
            openingClockOutCamera = true;
            clockAction = 'out';
            const button = clockOutForm.querySelector('button[type="submit"]');
            if (button) button.disabled = true;
            try {
                document.getElementById('clockOutSelfie').value = '';
                setClockStatus('Capture your photo to complete clock out.', 'info');
                await openCamera();
            } catch (error) {
                closeCameraModal();
                setClockStatus('Allow camera access and capture a photo to clock out.', 'error');
                alert('Allow camera access and capture a photo to clock out.');
            } finally {
                openingClockOutCamera = false;
                if (button) button.disabled = false;
            }
        });

        useCamera?.addEventListener('click', () => {
            if (clockAction === 'out') {
                if (!capturedSelfie) {
                    alert('Capture your photo before clocking out.');
                    return;
                }
                document.getElementById('clockOutSelfie').value = capturedSelfie;
                document.getElementById('clockOutTimezone').value = window.PMSTime.timeZone;
                closeCameraModal();
                window.PMSClockCapture.submit(clockOutForm);
                return;
            }

            if (!capturedSelfie) {
                setClockStatus('Capture your attendance photo before continuing.', 'error');
                return;
            }
            selfieInput.value = capturedSelfie;

            if (timezoneInput) {
                timezoneInput.value = window.PMSTime.timeZone;
            }
            canSubmitClockIn = true;
            setClockStatus('Photo ready. Completing clock in...', 'success');
            closeCameraModal();
            window.PMSClockCapture.submit(clockInForm).then(saved => { if (!saved) canSubmitClockIn = false; });
        });




});
