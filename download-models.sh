#!/bin/bash
BASE="https://github.com/justadudewhohacks/face-api.js/raw/master/weights"
DEST="assets/js/models"
mkdir -p $DEST
FILES=(
  "tiny_face_detector_model-weights_manifest.json"
  "tiny_face_detector_model-shard1"
  "face_landmark_68_model-weights_manifest.json"
  "face_landmark_68_model-shard1"
  "face_recognition_model-weights_manifest.json"
  "face_recognition_model-shard1"
  "face_recognition_model-shard2"
)
for f in "${FILES[@]}"; do
  echo "Downloading $f..."
  wget -q "$BASE/$f" -O "$DEST/$f"
done
echo "Done! Models saved to $DEST"
