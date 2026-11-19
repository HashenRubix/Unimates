import { useEffect, useRef } from "react";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

const DEFAULT_CENTER = [7.8731, 80.7718]; // Sri Lanka, only used before a point is chosen

// Shows a map. If onPick is given, clicking the map picks a point.
export default function MapPreview({ lat, lng, onPick, className = "h-48" }) {
  const el = useRef(null);
  const map = useRef(null);
  const marker = useRef(null);
  const pick = useRef(onPick);

  // Keep the newest onPick without rebuilding the map.
  useEffect(() => {
    pick.current = onPick;
  }, [onPick]);

  // Create the map once.
  useEffect(() => {
    const m = L.map(el.current, { scrollWheelZoom: false }).setView(DEFAULT_CENTER, 7);
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(m);

    m.on("click", (e) => {
      if (!pick.current) return;
      const p = e.latlng.wrap(); // keeps longitude inside -180..180
      pick.current(p.lat, p.lng);
    });

    map.current = m;
    return () => {
      m.remove();
      map.current = null;
      marker.current = null;
    };
  }, []);

  
  useEffect(() => {
    const m = map.current;
    if (!m) return;

    if (typeof lat !== "number" || typeof lng !== "number") {
      marker.current?.remove();
      marker.current = null;
      return;
    }

    if (marker.current) {
      marker.current.setLatLng([lat, lng]);
    } else {
      marker.current = L.circleMarker([lat, lng], {
        radius: 9,
        color: "#0a1f44",
        weight: 2,
        fillColor: "#2979ff",
        fillOpacity: 0.9,
      }).addTo(m);
    }
    m.setView([lat, lng], Math.max(m.getZoom(), 13));
  }, [lat, lng]);

  
  return <div ref={el} className={`isolate w-full rounded-xl ${className}`} />;
}