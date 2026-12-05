// TEMPORARY - pretends to talk to the server so pages can show their
// "loading", "sending" and "saved" states. Nothing is saved anywhere.
// BACKEND PLACEHOLDER: replace each function with a real request when the
// backend team provides the endpoints. services/api.js stays empty until then.

import { getThreadsForUser } from "../data/mockConversations";
import { MOCK_LISTINGS, getListingById } from "../data/mockListings";
import { getRatingSummary } from "../data/mockReviews";
import { MOCK_BEESTIES } from "../data/mockBeesties";
import { MOCK_USERS } from "../data/mockUsers";

function fakeDelay(ms = 700) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

// ----- Messages -----

// Backend tables: chat_thread + chat_message.
export async function fetchConversations(userId) {
  await fakeDelay(450);
  return getThreadsForUser(userId);
}

// Backend table chat_message: thread_id, sender_id, message_text.
export async function sendMessage({ threadId, text }) {
  void threadId;
  void text;
  await fakeDelay(250);
  return { ok: true };
}

// BACKEND PLACEHOLDER: mark incoming messages in a thread as read (is_read = true / read_at = now()).
export async function markConversationRead(threadId) {
  void threadId;
  await fakeDelay(100);
  return { ok: true };
}

// ----- Settings -----

// Backend table user: first_name, last_name, sex are the editable fields.
export async function updateProfile({ firstName, lastName, sex }) {
  void firstName;
  void lastName;
  void sex;
  await fakeDelay(600);
  return { ok: true };
}

// ----- Room Details -----

// Backend `report` table: listing_id, reporter_id, reason (text).
// One report per person per listing.
export async function submitReport({ listingId, reason, details }) {
  void listingId;
  void reason;
  void details;
  await fakeDelay();
  failIfSimulating();
  return { ok: true };
}

// Backend `review` table: listing_id, reviewer_id, rating (1-5), comment,
// proof_document_url, tenant_status (Current / Past). New reviews start as
// "Pending" until an admin verifies the proof. One review per person per listing.
export async function submitReview({
  listingId,
  rating,
  tenantStatus,
  comment,
  proofFile,
}) {
  void listingId;
  void rating;
  void tenantStatus;
  void comment;
  void proofFile;
  await fakeDelay();
  failIfSimulating();
  return { ok: true };
}

// ----- Post a Room -----

// BACKEND PLACEHOLDER: the real request must send the photos as files
// (multipart form data). Nothing is saved here.
// listing.photos is a list of File objects; the first one is the cover photo.
export async function submitListing(listing) {
  void listing;
  await fakeDelay(900);
  return { ok: true };
}

// ----- My Listings -----

// Backend (my_listings.php, action "update_status"): listing_id + new_status.
// The Keeper may only choose Available, Occupied or Removed.
// BACKEND PLACEHOLDER: nothing is saved here.
export async function updateListingStatus({ listingId, status }) {
  void listingId;
  void status;
  await fakeDelay(500);
  return { ok: true };
}

// Backend (my_listings.php, action "edit_listing"): the same fields as Post a
// Room. New photos are sent as files (multipart form data).
// BACKEND PLACEHOLDER: nothing is saved here.
export async function updateListing({ listingId, listing }) {
  void listingId;
  void listing;
  await fakeDelay(800);
  return { ok: true };
}

// ----- BuzzBot -----

// Backend (chatbot_api.php): POST JSON { action: "send", message, csrf_token }
// and the server answers { reply } or { error }. The server keeps the chat
// history, so the frontend only sends the newest message.
// BACKEND PLACEHOLDER: there is NO AI connection yet. This returns a clearly
// labelled placeholder so nobody mistakes it for a real answer.
export async function sendBuzzBotMessage({ message }) {
  void message;
  await fakeDelay(900);
  return {
    reply:
      "Thanks for your message! 🐝 BuzzBot is not connected to the HIVE assistant yet, so I can't answer questions in this preview. Once the backend is connected, I'll be able to help with rooms, listings, verification, and chat.",
  };
}

// Backend (chatbot_api.php): POST JSON { action: "clear", csrf_token }.
// BACKEND PLACEHOLDER: nothing to clear on a server yet.
export async function clearBuzzBotChat() {
  await fakeDelay(100);
  return { ok: true };
}

// ----- Hives Hub and Room Details -----

// TESTING ONLY: change to true to see the "Something went wrong" screens.
// Change it back to false when you are done.
const SIMULATE_ERROR = false;

function failIfSimulating() {
  if (SIMULATE_ERROR) throw new Error("Simulated network error");
}

// BACKEND PLACEHOLDER: replace with a real request for all listings.
// Each listing must come with its rating: { average, count } (average of
// VERIFIED reviews only).
// Rules for the real version (so the loading and error screens keep working):
//   - if the request fails or the server answers with an error, THROW an error
//   - otherwise return the list of listings
export async function fetchListings() {
  await fakeDelay(700);
  failIfSimulating();

  return MOCK_LISTINGS.map((listing) => ({
    ...listing,
    rating: getRatingSummary(listing.id),
  }));
}

// BACKEND PLACEHOLDER: replace with a real request for one listing.
// Rules for the real version:
//   - listing does not exist (server says "not found")  -> return null
//   - request fails or any other server error           -> THROW an error
//   - otherwise return the listing
export async function fetchListingById(listingId) {
  await fakeDelay(600);
  failIfSimulating();

  return getListingById(listingId) ?? null;
}

// ----- Page loading: Find a Beestie, My Listings, Settings -----

// BACKEND PLACEHOLDER: replace with a real request for public Beestie profiles.
// Real version: THROW on failure, otherwise return the list.
export async function fetchBeesties() {
  await fakeDelay(700);
  failIfSimulating();
  return MOCK_BEESTIES;
}

// BACKEND PLACEHOLDER: replace with a real request for the Keeper's own
// listings. Real version: THROW on failure, otherwise return the list.
export async function fetchMyListings(keeperId) {
  await fakeDelay(700);
  failIfSimulating();
  return MOCK_LISTINGS.filter((listing) => listing.keeper.id === keeperId);
}

// BACKEND PLACEHOLDER: replace with a real request for the account details.
// Real version: THROW on failure, otherwise return the user.
export async function fetchAccount(userId) {
  await fakeDelay(600);
  failIfSimulating();
  return Object.values(MOCK_USERS).find((user) => user.id === userId) ?? null;
}

// ----- Button actions (spinners) -----
// Rules for every real version below: THROW an Error when it fails. The
// error's message (if any) is shown to the person, so for example the login
// request should throw new Error("Incorrect username or password.").

// BACKEND PLACEHOLDER: real login request. Nothing is checked here.
export async function loginRequest({ username, password, turnstileToken }) {
  void username;
  void password;
  void turnstileToken;
  await fakeDelay(900);
  failIfSimulating();
  return { ok: true };
}

// BACKEND PLACEHOLDER: real signup request (multipart form data with the
// COR / valid ID file). Nothing is saved here.
export async function signupRequest(details) {
  void details;
  await fakeDelay(1000);
  failIfSimulating();
  return { ok: true };
}

// BACKEND PLACEHOLDER: real logout request.
export async function logoutRequest() {
  await fakeDelay(500);
  failIfSimulating();
  return { ok: true };
}

// BACKEND PLACEHOLDER: saves the person's Beestie profile.
export async function saveBeestieProfile(profile) {
  void profile;
  await fakeDelay(700);
  failIfSimulating();
  return { ok: true };
}

// BACKEND PLACEHOLDER: finds or creates a conversation with another person
// (a Keeper from a listing, or a Beestie). listingId is null for Beesties.
export async function startConversation({ listingId = null, otherUserId }) {
  void listingId;
  void otherUserId;
  await fakeDelay(600);
  failIfSimulating();
  return { ok: true };
}
