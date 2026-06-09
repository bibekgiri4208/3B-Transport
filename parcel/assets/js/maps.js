// Google Maps integration for Parcel Delivery System

class ParcelMaps {
    constructor() {
        this.map = null;
        this.markers = [];
        this.directionsService = null;
        this.directionsRenderer = null;
        this.autocompleteInstances = [];
    }

    initMap(containerId, options = {}) {
        const defaultOptions = {
            center: { lat: 40.7128, lng: -74.0060 }, // New York
            zoom: 12,
            styles: this.getMapStyles()
        };

        const mapOptions = { ...defaultOptions, ...options };
        
        this.map = new google.maps.Map(document.getElementById(containerId), mapOptions);
        this.directionsService = new google.maps.DirectionsService();
        this.directionsRenderer = new google.maps.DirectionsRenderer();
        this.directionsRenderer.setMap(this.map);

        return this.map;
    }

    getMapStyles() {
        return [
            {
                "featureType": "all",
                "elementType": "geometry",
                "stylers": [{ "color": "#f5f5f5" }]
            },
            {
                "featureType": "all",
                "elementType": "labels.text.fill",
                "stylers": [{ "gamma": 0.01 }, { "lightness": 20 }]
            },
            {
                "featureType": "all",
                "elementType": "labels.text.stroke",
                "stylers": [{ "saturation": -31 }, { "lightness": -33 }, { "weight": 2 }, { "gamma": 0.8 }]
            },
            {
                "featureType": "all",
                "elementType": "labels.icon",
                "stylers": [{ "visibility": "off" }]
            },
            {
                "featureType": "administrative",
                "elementType": "geometry",
                "stylers": [{ "color": "#a7a7a7" }]
            },
            {
                "featureType": "landscape",
                "elementType": "geometry",
                "stylers": [{ "lightness": 30 }]
            },
            {
                "featureType": "poi",
                "elementType": "geometry",
                "stylers": [{ "saturation": 20 }]
            },
            {
                "featureType": "poi.park",
                "elementType": "geometry",
                "stylers": [{ "hue": "#00ff6a" }, { "saturation": -10 }]
            },
            {
                "featureType": "road",
                "elementType": "geometry",
                "stylers": [{ "lightness": 10 }, { "saturation": -30 }]
            },
            {
                "featureType": "road",
                "elementType": "geometry.stroke",
                "stylers": [{ "saturation": 25 }, { "lightness": 25 }]
            },
            {
                "featureType": "water",
                "elementType": "all",
                "stylers": [{ "lightness": -20 }]
            }
        ];
    }

    addMarker(position, title = '', icon = null) {
        const marker = new google.maps.Marker({
            position: position,
            map: this.map,
            title: title,
            icon: icon
        });

        this.markers.push(marker);
        return marker;
    }

    addParcelMarker(parcelData) {
        const icon = {
            url: '/assets/images/parcel-marker.png',
            scaledSize: new google.maps.Size(32, 32),
            origin: new google.maps.Point(0, 0),
            anchor: new google.maps.Point(16, 32)
        };

        const marker = this.addMarker(
            { lat: parseFloat(parcelData.lat), lng: parseFloat(parcelData.lng) },
            `Parcel: ${parcelData.tracking_number}`,
            icon
        );

        const infoWindow = new google.maps.InfoWindow({
            content: this.getParcelInfoWindowContent(parcelData)
        });

        marker.addListener('click', () => {
            infoWindow.open(this.map, marker);
        });

        return marker;
    }

    getParcelInfoWindowContent(parcel) {
        return `
            <div class="p-2 max-w-xs">
                <h3 class="font-semibold text-gray-800">Parcel #${parcel.tracking_number}</h3>
                <p class="text-sm text-gray-600 mt-1">Status: ${parcel.status}</p>
                <p class="text-sm text-gray-600">Receiver: ${parcel.receiver_name}</p>
                <p class="text-sm text-gray-600">Address: ${parcel.delivery_address}</p>
                <div class="mt-2">
                    <a href="/customer/track.php?tracking=${parcel.tracking_number}" 
                       class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        Track Parcel
                    </a>
                </div>
            </div>
        `;
    }

    calculateRoute(origin, destination, waypoints = []) {
        const request = {
            origin: origin,
            destination: destination,
            waypoints: waypoints,
            travelMode: google.maps.TravelMode.DRIVING,
            optimizeWaypoints: true
        };

        return new Promise((resolve, reject) => {
            this.directionsService.route(request, (result, status) => {
                if (status === 'OK') {
                    this.directionsRenderer.setDirections(result);
                    resolve(result);
                } else {
                    reject(new Error(`Directions request failed: ${status}`));
                }
            });
        });
    }

    initAddressAutocomplete(inputElement, types = ['address']) {
        const autocomplete = new google.maps.places.Autocomplete(inputElement, {
            types: types,
            componentRestrictions: { country: 'us' }
        });

        autocomplete.addListener('place_changed', () => {
            const place = autocomplete.getPlace();
            if (!place.geometry) {
                console.warn('No details available for input: ' + place.name);
                return;
            }

            // Trigger custom event
            const event = new CustomEvent('place_changed', {
                detail: { place: place }
            });
            inputElement.dispatchEvent(event);
        });

        this.autocompleteInstances.push(autocomplete);
        return autocomplete;
    }

    getDistanceMatrix(origins, destinations, mode = 'driving') {
        const service = new google.maps.DistanceMatrixService();

        return new Promise((resolve, reject) => {
            service.getDistanceMatrix({
                origins: origins,
                destinations: destinations,
                travelMode: google.maps.TravelMode[mode.toUpperCase()],
                unitSystem: google.maps.UnitSystem.IMPERIAL
            }, (response, status) => {
                if (status === 'OK') {
                    resolve(response);
                } else {
                    reject(new Error(`Distance Matrix request failed: ${status}`));
                }
            });
        });
    }

    clearMarkers() {
        this.markers.forEach(marker => {
            marker.setMap(null);
        });
        this.markers = [];
    }

    fitBoundsToMarkers(padding = 50) {
        if (this.markers.length === 0) return;

        const bounds = new google.maps.LatLngBounds();
        
        this.markers.forEach(marker => {
            bounds.extend(marker.getPosition());
        });

        this.map.fitBounds(bounds, padding);
    }

    // Real-time tracking for riders
    initRiderTracking(riderId, updateInterval = 5000) {
        this.trackingInterval = setInterval(async () => {
            try {
                const position = await this.getCurrentPosition();
                await this.updateRiderPosition(riderId, position);
                
                // Update rider marker
                this.updateRiderMarker(riderId, position);
            } catch (error) {
                console.error('Error updating rider position:', error);
            }
        }, updateInterval);
    }

    getCurrentPosition() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Geolocation is not supported'));
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    resolve({
                        lat: position.coords.latitude,
                        lng: position.coords.longitude
                    });
                },
                (error) => {
                    reject(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        });
    }

    async updateRiderPosition(riderId, position) {
        // Send position to server
        const response = await fetch('/api/rider/position', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                rider_id: riderId,
                lat: position.lat,
                lng: position.lng
            })
        });

        if (!response.ok) {
            throw new Error('Failed to update rider position');
        }
    }

    updateRiderMarker(riderId, position) {
        // Remove existing rider marker
        const existingMarker = this.markers.find(m => m.riderId === riderId);
        if (existingMarker) {
            existingMarker.setMap(null);
            this.markers = this.markers.filter(m => m !== existingMarker);
        }

        // Add new rider marker
        const icon = {
            url: '/assets/images/rider-marker.png',
            scaledSize: new google.maps.Size(40, 40),
            origin: new google.maps.Point(0, 0),
            anchor: new google.maps.Point(20, 40)
        };

        const marker = this.addMarker(position, `Rider ${riderId}`, icon);
        marker.riderId = riderId;

        // Add animation for rider movement
        if (existingMarker) {
            this.animateMarkerMovement(existingMarker.getPosition(), position, marker);
        }
    }

    animateMarkerMovement(from, to, marker) {
        const steps = 50;
        const latStep = (to.lat - from.lat) / steps;
        const lngStep = (to.lng - from.lng) / steps;
        let currentStep = 0;

        const animate = () => {
            if (currentStep >= steps) return;

            const newPosition = {
                lat: from.lat + (latStep * currentStep),
                lng: from.lng + (lngStep * currentStep)
            };

            marker.setPosition(newPosition);
            currentStep++;

            requestAnimationFrame(animate);
        };

        animate();
    }

    stopRiderTracking() {
        if (this.trackingInterval) {
            clearInterval(this.trackingInterval);
        }
    }

    // Geocoding functions
    geocodeAddress(address) {
        const geocoder = new google.maps.Geocoder();

        return new Promise((resolve, reject) => {
            geocoder.geocode({ address: address }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    resolve({
                        address: results[0].formatted_address,
                        location: results[0].geometry.location,
                        place_id: results[0].place_id
                    });
                } else {
                    reject(new Error(`Geocode was not successful: ${status}`));
                }
            });
        });
    }

    reverseGeocode(lat, lng) {
        const geocoder = new google.maps.Geocoder();
        const latlng = { lat: parseFloat(lat), lng: parseFloat(lng) };

        return new Promise((resolve, reject) => {
            geocoder.geocode({ location: latlng }, (results, status) => {
                if (status === 'OK' && results[0]) {
                    resolve(results[0].formatted_address);
                } else {
                    reject(new Error(`Reverse geocode was not successful: ${status}`));
                }
            });
        });
    }
}

// Initialize maps globally
document.addEventListener('DOMContentLoaded', function() {
    window.ParcelMaps = new ParcelMaps();
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ParcelMaps;
}