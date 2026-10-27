import "bootstrap/dist/css/bootstrap.min.css";
import "bootstrap";
import { setOptions, importLibrary } from "@googlemaps/js-api-loader";

setOptions({
  key: import.meta.env.VITE_GOOGLE_MAPS_KEY,
  v: "weekly",
});

window.importLibrary = importLibrary;

import.meta.glob(["../imagens/**"]);
