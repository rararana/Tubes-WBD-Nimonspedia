const minRange = document.getElementById("minRange");
const maxRange = document.getElementById("maxRange");
const minInput = document.getElementById("minInput");
const maxInput = document.getElementById("maxInput");
const track = document.getElementById("track");

const minGap = 100000;

function updateTrack() {
  const min = parseInt(minRange.value);
  const max = parseInt(maxRange.value);
  const percent1 = (min / minRange.max) * 100;
  const percent2 = (max / maxRange.max) * 100;
  track.style.background = `linear-gradient(to right, #a5d6a7 ${percent1}%, #1b8f3a ${percent1}%, #1b8f3a ${percent2}%, #a5d6a7 ${percent2}%)`;
}

function syncRangeToInput() {
  let minVal = parseInt(minRange.value);
  let maxVal = parseInt(maxRange.value);

  if (maxVal - minVal <= minGap) {
    if (event.target === minRange) minRange.value = maxVal - minGap;
    else maxRange.value = minVal + minGap;
  }

  minInput.value = minRange.value;
  maxInput.value = maxRange.value;
  updateTrack();
}

function syncInputToRange() {
  let minVal = parseInt(minInput.value);
  let maxVal = parseInt(maxInput.value);

  if (maxVal - minVal <= minGap) maxVal = minVal + minGap;
  if (minVal < 0) minVal = 0;
  if (maxVal > 16000000) maxVal = 16000000;

  minRange.value = minVal;
  maxRange.value = maxVal;
  updateTrack();
}

function resetRange() {
  minRange.value = 0;
  maxRange.value = 16000000;
  minInput.value = 0;
  maxInput.value = 16000000;
  updateTrack();
}

minRange.addEventListener("input", syncRangeToInput);
maxRange.addEventListener("input", syncRangeToInput);
minInput.addEventListener("input", syncInputToRange);
maxInput.addEventListener("input", syncInputToRange);

updateTrack();
