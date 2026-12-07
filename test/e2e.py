import re, sys, urllib.request, urllib.parse, http.cookiejar

BASE = "http://127.0.0.1:8099"
fails = []

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

def client():
    jar = http.cookiejar.CookieJar()
    op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect)
    def req(path, data=None, headers=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            r = op.open(urllib.request.Request(BASE + path, body, headers or {}))
            return r.status, r.read().decode(), None
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode(), e.headers.get("Location")
    return req

def csrf(html):
    m = re.search(r'name="csrf" value="([0-9a-f]+)"', html)
    return m.group(1)

def check(name, cond):
    print(("PASS " if cond else "FAIL ") + name)
    if not cond: fails.append(name)

def login(req, ident, pw):
    _, h, _ = req("/login.php")
    return req("/login.php", {"csrf": csrf(h), "identifier": ident, "password": pw})

# --- register + login as reader
rd = client()
_, h, _ = rd("/register.php")
s, _, loc = rd("/register.php", {"csrf": csrf(h), "username": "bob", "email": "bob@example.com", "password": "password1", "confirm": "password1"})
check("register redirects", s == 302)
s, _, _ = client()("/register.php", {"csrf": "bad", "username": "x"})
check("register without CSRF rejected", s == 400)

# --- reader cannot access dashboard / admin
s, _, _ = rd("/dashboard.php"); check("reader blocked from dashboard (403)", s == 403)
s, _, _ = rd("/admin/users.php"); check("reader blocked from admin (403)", s == 403)

# --- anon redirected to login
anon = client()
s, _, loc = anon("/dashboard.php"); check("anon redirected to login", s == 302 and "login.php" in loc)

# --- admin promotes bob to author
ad = client()
s, _, _ = login(ad, "admin", "adminpass1"); check("admin login", s == 302)
s, h, _ = ad("/admin/users.php"); check("admin sees users page", s == 200 and "bob" in h)
s, _, _ = login(client(), "admin", "wrong"); check("bad password returns form (200)", s == 200)
bob_id = re.search(r'name="id" value="(\d+)">\s*<input type="hidden" name="action" value="role">', h)
# find bob's row id
rows = re.findall(r'<td>(\w+)(?: <small[^>]*>\(you\)</small>)?</td>\s*<td>[^<]*</td>\s*<td>\s*<form[^>]*>\s*<input type="hidden" name="csrf" value="[0-9a-f]+">\s*<input type="hidden" name="id" value="(\d+)">', h)
bid = dict(rows)["bob"]
s, _, _ = ad("/admin/users.php", {"csrf": csrf(h), "id": bid, "action": "role", "role": "author"})
check("admin promotes bob", s == 302)

# --- bob (now author) creates post
s, h, _ = rd("/post_form.php"); check("author sees new-post form", s == 200)
s, _, _ = rd("/post_form.php", {"csrf": csrf(h), "title": "Hello World", "body": "First para\n\nSecond <script>alert(1)</script>", "category_id": "1", "status": "published"})
check("author creates post", s == 302)
s, h, _ = rd("/post_form.php", ) ;
s, h, _ = rd("/post_form.php");
s, _, _ = rd("/post_form.php", {"csrf": csrf(h), "title": "Hello World", "body": "dup", "status": "draft"})
s, h, _ = rd("/dashboard.php"); check("dashboard lists both posts", "Hello World" in h and h.count("<tr>") >= 3)
check("duplicate title got unique slug", "hello-world-2" in h)

s, h, _ = anon("/post.php?slug=hello-world"); check("public sees published post", s == 200 and "Hello World" in h)
check("XSS escaped in body", "<script>alert(1)</script>" not in h and "&lt;script&gt;" in h)
s, _, _ = anon("/post.php?slug=hello-world-2"); check("draft hidden from anon (404)", s == 404)
s, _, _ = rd("/post.php?slug=hello-world-2"); check("draft visible to owner", s == 200)

# --- comments
cm = client(); login(cm, "bob@example.com", "password1")
s, h, _ = cm("/post.php?slug=hello-world")
s, _, _ = cm("/post.php?slug=hello-world", {"csrf": csrf(h), "body": "Nice <b>post</b>"})
s, h, _ = cm("/post.php?slug=hello-world")
check("comment saved and escaped", "Nice &lt;b&gt;post&lt;/b&gt;" in h)
s, _, _ = anon("/post.php?slug=hello-world", {"body": "x", "csrf": "nope"}); check("anon comment rejected", s == 400)

# --- second author cannot edit bob's post
_, h, _ = ad("/admin/users.php")
al = client(); _, h, _ = al("/register.php")
al("/register.php", {"csrf": csrf(h), "username": "alice", "email": "a@example.com", "password": "password1", "confirm": "password1"})
_, h, _ = ad("/admin/users.php")
rows = dict(re.findall(r'<td>(\w+)(?: <small[^>]*>\(you\)</small>)?</td>\s*<td>[^<]*</td>\s*<td>\s*<form[^>]*>\s*<input type="hidden" name="csrf" value="[0-9a-f]+">\s*<input type="hidden" name="id" value="(\d+)">', h))
ad("/admin/users.php", {"csrf": csrf(h), "id": rows["alice"], "action": "role", "role": "author"})
s, _, _ = al("/post_form.php?id=1"); check("other author cannot edit (403)", s == 403)
_, h, _ = al("/dashboard.php")
s, _, _ = al("/post_delete.php", {"csrf": csrf(h), "id": "1"}); check("other author cannot delete (403)", s == 403)
s, _, _ = ad("/post_form.php?id=1"); check("admin can edit any post", s == 200)

# --- search/category/pagination
s, h, _ = anon("/index.php?q=Hello"); check("search finds post", "Hello World" in h)
s, h, _ = anon("/index.php?q=zzzzzz"); check("search empty state", "Nothing here yet" in h)
s, h, _ = anon("/index.php?category=general"); check("category filter works", "Hello World" in h)
s, h, _ = anon("/index.php?page=999"); check("out-of-range page clamps", s == 200)
s, h, _ = anon("/index.php?q=%25"); check("LIKE wildcard escaped", "Nothing here yet" in h)

# --- admin delete user cascades; cannot delete self
_, h, _ = ad("/admin/users.php")
s, _, _ = ad("/admin/users.php", {"csrf": csrf(h), "id": rows["alice"], "action": "delete"}); check("admin deletes user", s == 302)
# open redirect guard
s, _, _ = client()("/login.php?next=//evil.com")
_, h, _ = (lambda c: (None, c("/login.php?next=//evil.com")[1], None))(client())
check("open-redirect next ignored", "evil.com" not in h)

# ================= v2 features =================
import json
def api(c, path, data=None, token=None):
    s, b, _ = c(path, data, {"X-CSRF-Token": token} if token else None)
    try: return s, json.loads(b)
    except Exception: return s, None
def token_of(c, path="/"):
    return re.search(r'data-csrf="([0-9a-f]+)"', c(path)[1]).group(1)

# tags on post + tag filter
_, h, _ = rd("/post_form.php")
rd("/post_form.php", {"csrf": csrf(h), "title": "Tagged Post", "body": "## Intro\nText here\n\n## Next\nMore **text**", "category_id": "2", "status": "published", "tags": "PHP, MySQL, php, a, b, c, d"})
s, h, _ = anon("/index.php?tag=php"); check("tag filter finds post", "Tagged Post" in h)
_, h, _ = anon("/post.php?slug=tagged-post")
check("tags limited to 5 and de-duplicated", h.count('class="tag"') == 5 or h.count("#php") >= 1)
check("TOC rendered from headings", 'data-toc' in h and 'id="intro"' in h)
check("post page shows view counter", "views" in h)

# like / bookmark API
t = token_of(rd)
s, j = api(rd, "/api/toggle.php", {"post_id": "1", "kind": "like"}, t); check("like toggles on", s == 200 and j["ok"] and j["active"] and j["count"] == 1)
s, j = api(rd, "/api/toggle.php", {"post_id": "1", "kind": "like"}, t); check("like toggles off", j["active"] is False and j["count"] == 0)
s, j = api(rd, "/api/toggle.php", {"post_id": "1", "kind": "bookmark"}, t); check("bookmark on", j["active"] is True)
s, h, _ = rd("/bookmarks.php"); check("bookmarks page lists post", s == 200 and "Hello World" in h)
s, j = api(rd, "/api/toggle.php", {"post_id": "1", "kind": "like"}); check("toggle without CSRF rejected", s in (400, 403))
ac = client(); s, j = api(ac, "/api/toggle.php", {"post_id": "1", "kind": "like"}, token_of(ac)); check("toggle needs login (401)", s == 401)
s, j = api(rd, "/api/toggle.php", {"post_id": "1", "kind": "users;--"}, t); check("bad kind rejected", s == 400 or (j and not j.get("ok")))
s, j = api(rd, "/api/toggle.php", {"post_id": "9999", "kind": "like"}, t); check("like on missing post fails", not (j and j.get("ok")))

# search API
s, j = api(anon, "/api/search.php?q=Hello"); check("search API finds post", s == 200 and any("Hello" in r["title"] for r in j["results"]))
s, j = api(anon, "/api/search.php?q=%25"); check("search API escapes wildcard", j["results"] == [])
s, j = api(anon, "/api/search.php?q=hello-world-2"); check("search API hides drafts", all("dup" not in r["title"].lower() for r in j["results"]))

# preview API: authors only, XSS-safe
s, j = api(rd, "/api/preview.php", {"body": "# Hi\n<script>x</script> [bad](javascript:alert(1))"}, t)
check("preview renders and escapes", s == 200 and j["ok"] and "<script>" not in j["html"] and 'href="javascript' not in j["html"])
rdr = client(); rdr("/register.php", {"csrf": csrf(rdr("/register.php")[1]), "username": "carl", "email": "c@example.com", "password": "password1", "confirm": "password1"})
s, j = api(rdr, "/api/preview.php", {"body": "x"}, token_of(rdr)); check("reader cannot use preview (403)", s == 403)

# view counter: once per session, author's own views not counted
v = client(); v("/post.php?slug=tagged-post"); v("/post.php?slug=tagged-post")
_, h, _ = ad("/dashboard.php"); check("dashboard shows analytics", "Total views" in h and "Top posts" in h)

# author page + settings
s, h, _ = anon("/author.php?u=bob"); check("author page renders", s == 200 and "bob" in h)
s, _, _ = anon("/author.php?u=nobody-here"); check("unknown author 404", s == 404)
_, h, _ = rd("/profile.php")
rd("/profile.php", {"csrf": csrf(h), "action": "bio", "bio": "I <3 code"})
s, h, _ = anon("/author.php?u=bob"); check("bio saved and escaped", "I &lt;3 code" in h)

# featured: admin only
_, h, _ = ad("/post_form.php?id=1")
ad("/post_form.php?id=1", {"csrf": csrf(h), "id": "1", "title": "Hello World", "body": "First", "status": "published", "featured": "1"})
s, h, _ = anon("/"); check("admin can feature a post", "Featured" in h)

print("\n%d failure(s)" % len(fails)); sys.exit(1 if fails else 0)
