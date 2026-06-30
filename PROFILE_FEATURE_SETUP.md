# Admin Profile Feature - Setup Guide

## Overview
This update adds a comprehensive admin profile management feature to the Library Management System. Admins can now view and edit their profile information, including contact details, institutional information, and upload a profile picture.

## New Features

### 1. **Profile Page** (`admin/profile.php`)
   - View current profile information
   - Edit personal details (name, email, phone, city, state)
   - Edit address information
   - Edit institutional/organization information
   - Write a bio/about section
   - Upload and manage profile picture

### 2. **Profile Picture Upload**
   - Supports JPG, JPEG, PNG, and GIF formats
   - Maximum file size: 5MB
   - Automatically stores in `assets/images/profiles/` directory
   - Replaces old profile picture when new one is uploaded

### 3. **Updated Admin Menu**
   - "My Profile" link in the top-right user dropdown menu
   - Easy access to profile page from any admin page

## Setup Instructions

### Step 1: Run Database Migration
Execute the SQL migration to add new columns to the admins table:

```sql
-- Run this SQL file: database/add_admin_profile_fields.sql
```

The migration adds the following columns to the `admins` table:
- `phone` - Admin's phone number
- `address` - Admin's address
- `institution_name` - Name of the institution/organization
- `city` - City
- `state` - State/Province
- `bio` - Bio/About information
- `profile_picture` - Profile picture filename
- `updated_at` - Timestamp of last update

### Step 2: Create Profile Picture Directory
The system will automatically create the profile pictures directory at:
```
assets/images/profiles/
```

Make sure the `assets/images/` directory has write permissions (chmod 755 or 777).

### Step 3: Verify Installation
1. Login to the admin dashboard
2. Click on your name in the top-right corner
3. Select "My Profile"
4. You should see the profile page with edit form

## File Structure

```
admin/
  └── profile.php                    (New profile page)

includes/
  └── header.php                     (Updated with profile link)

database/
  └── add_admin_profile_fields.sql   (New migration file)

assets/
  └── images/
      └── profiles/                  (Auto-created directory for profile pics)
```

## Features in Detail

### Profile Picture
- Click "Change Picture" button to upload a new profile picture
- Supports drag-and-drop in the future enhancement
- Old pictures are automatically deleted when new ones are uploaded
- Max size: 5MB
- Accepted formats: JPG, JPEG, PNG, GIF

### Personal Information
- **Name** (required) - Full name of the admin
- **Email** (required) - Email address (must be unique across admins)
- **Phone** - Contact phone number
- **City** - City of residence
- **State/Province** - State or province

### Address Information
- Full address field for storing complete address

### Professional Information
- **Institution Name** - Name of library, school, or organization
- **Bio** - Brief bio or description (can include role, qualifications, etc.)

### Timestamps
- **Member Since** - Date the admin account was created
- **Last Updated** - When the profile was last modified

## Data Validation

- **Email**: Must be valid email format and unique across all admins
- **Name**: Cannot be empty
- **Phone**: Optional, no specific format validation
- **Profile Picture**: Size limit 5MB, only image formats allowed

## Security Features

1. Only logged-in admins can access their profile
2. Admins can only edit their own profile
3. Email uniqueness check prevents duplicate emails
4. File upload validation prevents non-image files
5. Old profile pictures are deleted to save space

## Usage

### Viewing Profile
1. Click on admin name in top-right corner
2. Select "My Profile"
3. View your current profile information

### Editing Profile
1. Go to "My Profile" page
2. Update any of the fields
3. Click "Save Changes"
4. You'll see a success message after saving

### Uploading Profile Picture
1. Click "Change Picture" button in the Profile Picture card
2. Select an image file from your computer
3. The image will be uploaded and displayed immediately

## Database Schema

### Updated Admins Table
```sql
ALTER TABLE admins ADD COLUMN phone VARCHAR(20) DEFAULT NULL;
ALTER TABLE admins ADD COLUMN address TEXT DEFAULT NULL;
ALTER TABLE admins ADD COLUMN institution_name VARCHAR(255) DEFAULT NULL;
ALTER TABLE admins ADD COLUMN city VARCHAR(100) DEFAULT NULL;
ALTER TABLE admins ADD COLUMN state VARCHAR(100) DEFAULT NULL;
ALTER TABLE admins ADD COLUMN bio TEXT DEFAULT NULL;
ALTER TABLE admins ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL;
ALTER TABLE admins ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
```

## Future Enhancements

Potential features to add:
- Drag-and-drop file upload for profile picture
- Profile picture crop/resize functionality
- Social media links
- Contact preferences
- Department/Role information
- Profile visibility settings
- Password change from profile page
- Two-factor authentication
- Activity log
- Profile completion percentage indicator

## Troubleshooting

### Profile Picture Not Uploading
- Check if `assets/images/` directory exists and has write permissions
- Verify file size is less than 5MB
- Check if file format is supported (JPG, JPEG, PNG, GIF)

### "Email already taken" Error
- The email is already associated with another admin account
- Use a different email address

### Profile Changes Not Saving
- Ensure you're logged in
- Check if all required fields (Name, Email) are filled
- Check database connection

### Profile Picture Directory Not Created
- Manually create the directory: `assets/images/profiles/`
- Set proper permissions (755 or 777)

## Support & Documentation

For more information on:
- File uploads: See `admin/profile.php` upload section
- Database queries: See `admin/profile.php` functions
- Form validation: See included validation code

---

**Version**: 1.0.0  
**Created**: April 23, 2026  
**Last Updated**: April 23, 2026
