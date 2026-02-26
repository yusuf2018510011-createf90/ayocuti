# 📦 Supabase Storage Setup Guide

## 🎯 Setup Profile Photo Upload to Supabase

### Step 1: Get Your Supabase Anon Key

1. Go to your Supabase Dashboard: https://supabase.com/dashboard/project/niifycyypvhaossecvdk/settings/api
2. Copy the **`anon` `public`** key
3. Open `config/supabase_storage.php`
4. Replace `YOUR_SUPABASE_ANON_KEY` with your actual key:

```php
define('SUPABASE_ANON_KEY', 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...your-actual-key');
```

### Step 2: Create Storage Bucket

1. Go to Supabase Dashboard → **Storage**
2. Click **New Bucket**
3. Bucket name: `profile-photos`
4. Settings:
   - ✅ **Public bucket** (so photos are publicly accessible)
   - ✅ **File size limit**: 5MB (or more)
   - ✅ **Allowed MIME types**: `image/jpeg`, `image/png`, `image/webp`, `image/gif`
5. Click **Create bucket**

### Step 3: Set Bucket Policies

1. Go to bucket `profile-photos` → **Policies**
2. Click **New Policy** → **Create a policy from scratch**
3. Add these policies:

#### Policy 1: Allow authenticated users to upload
```sql
Name: Allow authenticated uploads
Action: INSERT
Target: auth.uid() = auth.uid()
```

#### Policy 2: Allow public read access
```sql
Name: Allow public read
Action: SELECT
Target: true
```

#### Policy 3: Allow users to delete their own photos
```sql
Name: Allow delete own
Action: DELETE
Target: auth.uid() = auth.uid()
```

### Step 4: Test Upload

1. Go to: http://localhost/ayocuti_oldchat/index.php?page=settings
2. Upload a profile photo
3. Check if photo appears
4. Check Supabase Storage bucket - photo should be there

### Step 5: Update Existing User Photos (Optional)

If you have existing photos in local storage, you can migrate them:

```php
// Run this script once to migrate existing photos
require_once 'config/supabase_storage.php';

$users = $conn->query("SELECT id, profile_photo FROM users WHERE profile_photo LIKE 'uploads/profile/%'");

while ($user = $users->fetch_assoc()) {
    $localPath = $user['profile_photo'];
    if (file_exists($localPath)) {
        $file = [
            'name' => basename($localPath),
            'type' => mime_content_type($localPath),
            'size' => filesize($localPath),
            'tmp_name' => $localPath
        ];
        
        $result = uploadToSupabase($file);
        if ($result['success']) {
            $conn->query("UPDATE users SET profile_photo = '{$result['url']}' WHERE id = {$user['id']}");
            echo "Updated user {$user['id']}: {$result['url']}\n";
        }
    }
}
```

## 📁 File Structure

```
ayocuti_oldchat/
├── config/
│   ├── supabase_storage.php  ← Storage helper functions
│   └── database.php
├── ajax/
│   └── user_action.php  ← Updated to use Supabase Storage
└── uploads/
    └── profile/  ← Can be removed after migration
```

## 🔧 Features

- ✅ Upload profile photos to Supabase Storage
- ✅ Auto-delete old photos when updating
- ✅ File validation (type & size)
- ✅ Unique filenames
- ✅ Public URLs for photos
- ✅ Secure upload with authentication

## 🎯 API Endpoints Used

- **Upload**: `POST https://niifycyypvhaossecvdk.supabase.co/storage/v1/object/profile-photos/{filename}`
- **Delete**: `DELETE https://niifycyypvhaossecvdk.supabase.co/storage/v1/object/profile-photos/{filename}`
- **Public URL**: `https://niifycyypvhaossecvdk.supabase.co/storage/v1/object/public/profile-photos/{filename}`

## ⚠️ Important Notes

1. **Anon Key Security**: Never commit your anon key to public repositories
2. **Bucket Policies**: Make sure policies are set correctly for security
3. **File Size**: Max 2MB per file (configurable in code)
4. **File Types**: Only images (JPG, PNG, WEBP, GIF)
5. **Public Bucket**: Photos are publicly accessible via URL

## 🐛 Troubleshooting

### Error: "Invalid API key"
- Check your anon key in `config/supabase_storage.php`
- Make sure you copied the correct key from Supabase Dashboard

### Error: "Bucket not found"
- Create the `profile-photos` bucket in Supabase Storage
- Check bucket name spelling

### Error: "Permission denied"
- Check bucket policies in Supabase Storage
- Make sure public read access is enabled

### Photos not showing
- Check if bucket is public
- Check photo URL in browser
- Check CORS settings in Supabase Dashboard

## 📚 Resources

- [Supabase Storage Docs](https://supabase.com/docs/guides/storage)
- [Storage API Reference](https://supabase.com/docs/reference/javascript/storage-from)
- [Bucket Policies](https://supabase.com/docs/guides/storage/security/policies)

---

**Setup Complete!** ✅

After setup, all profile photos will be uploaded to Supabase Storage instead of local server! 🎉
