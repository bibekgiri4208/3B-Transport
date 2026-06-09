// Firebase Client SDK Integration
import { initializeApp } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-app.js";
import { getDatabase, ref, onValue, off, set, get, child } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-database.js";
import { getAnalytics } from "https://www.gstatic.com/firebasejs/10.7.1/firebase-analytics.js";

class FirebaseClient {
    constructor() {
        this.app = null;
        this.database = null;
        this.analytics = null;
        this.listeners = new Map();
        
        this.init();
    }

    init() {
        const firebaseConfig = {
            apiKey: "AIzaSyAU7czfuq_bt9Mw8QgbaAe_EzFTO9NACXU",
            authDomain: "parcel-delivery-d6de5.firebaseapp.com",
            projectId: "parcel-delivery-d6de5",
            storageBucket: "parcel-delivery-d6de5.firebasestorage.app",
            messagingSenderId: "606314987333",
            appId: "1:606314987333:web:5503cebb699f8b4a92c82c",
            measurementId: "G-882X8MH8KM",
            databaseURL: "https://parcel-delivery-d6de5-default-rtdb.firebaseio.com/"
        };

        try {
            this.app = initializeApp(firebaseConfig);
            this.database = getDatabase(this.app);
            this.analytics = getAnalytics(this.app);
            
            console.log('Firebase initialized successfully');
        } catch (error) {
            console.error('Firebase initialization error:', error);
        }
    }

    // Real-time parcel tracking
    trackParcel(parcelId, callback) {
        const parcelRef = ref(this.database, 'parcel_locations/' + parcelId);
        const statusRef = ref(this.database, 'parcel_status/' + parcelId);
        
        const locationListener = onValue(parcelRef, (snapshot) => {
            const data = snapshot.val();
            if (data && callback.onLocationUpdate) {
                callback.onLocationUpdate(data);
            }
        });

        const statusListener = onValue(statusRef, (snapshot) => {
            const data = snapshot.val();
            if (data && callback.onStatusUpdate) {
                callback.onStatusUpdate(data);
            }
        });

        // Store listeners for cleanup
        this.listeners.set(parcelId, { location: locationListener, status: statusListener });
        
        return {
            unsubscribe: () => {
                off(parcelRef);
                off(statusRef);
                this.listeners.delete(parcelId);
            }
        };
    }

    // Stop tracking a parcel
    stopTrackingParcel(parcelId) {
        const listeners = this.listeners.get(parcelId);
        if (listeners) {
            off(listeners.location);
            off(listeners.status);
            this.listeners.delete(parcelId);
        }
    }

    // Get parcel data once
    async getParcelData(parcelId) {
        try {
            const locationRef = ref(this.database, 'parcel_locations/' + parcelId);
            const statusRef = ref(this.database, 'parcel_status/' + parcelId);
            
            const [locationSnapshot, statusSnapshot] = await Promise.all([
                get(locationRef),
                get(statusRef)
            ]);
            
            return {
                location: locationSnapshot.val(),
                status: statusSnapshot.val()
            };
        } catch (error) {
            console.error('Error getting parcel data:', error);
            return null;
        }
    }

    // Update rider location (for rider app)
    async updateRiderLocation(riderId, lat, lng) {
        try {
            const riderRef = ref(this.database, 'rider_locations/' + riderId);
            await set(riderRef, {
                lat: lat,
                lng: lng,
                updated_at: Date.now(),
                timestamp: new Date().toISOString(),
                is_online: true
            });
            return true;
        } catch (error) {
            console.error('Error updating rider location:', error);
            return false;
        }
    }

    // Update rider availability
    async updateRiderAvailability(riderId, isOnline) {
        try {
            const availabilityRef = ref(this.database, 'rider_locations/' + riderId + '/is_online');
            await set(availabilityRef, isOnline);
            return true;
        } catch (error) {
            console.error('Error updating rider availability:', error);
            return false;
        }
    }

    // Listen for rider location updates
    trackRiderLocation(riderId, callback) {
        const riderRef = ref(this.database, 'rider_locations/' + riderId);
        
        const listener = onValue(riderRef, (snapshot) => {
            const data = snapshot.val();
            if (data && callback) {
                callback(data);
            }
        });

        this.listeners.set(`rider_${riderId}`, listener);
        
        return {
            unsubscribe: () => {
                off(riderRef);
                this.listeners.delete(`rider_${riderId}`);
            }
        };
    }

    // Get all online riders
    async getOnlineRiders() {
        try {
            const ridersRef = ref(this.database, 'rider_locations');
            const snapshot = await get(ridersRef);
            const riders = snapshot.val();
            
            if (!riders) return [];
            
            const onlineRiders = [];
            for (const [riderId, data] of Object.entries(riders)) {
                if (data.is_online) {
                    onlineRiders.push({
                        id: riderId,
                        ...data
                    });
                }
            }
            
            return onlineRiders;
        } catch (error) {
            console.error('Error getting online riders:', error);
            return [];
        }
    }

    // Cleanup all listeners
    cleanup() {
        for (const [key, listener] of this.listeners) {
            if (typeof listener === 'function') {
                off(listener);
            } else if (typeof listener === 'object') {
                off(listener.location);
                off(listener.status);
            }
        }
        this.listeners.clear();
    }
}

// Initialize Firebase client
let firebaseClient = null;

try {
    firebaseClient = new FirebaseClient();
} catch (error) {
    console.error('Failed to initialize Firebase client:', error);
}

export { firebaseClient };