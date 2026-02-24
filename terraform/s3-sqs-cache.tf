# S3 Bucket for Application Storage
resource "aws_s3_bucket" "app_storage" {
  bucket = var.s3_bucket_name != "" ? var.s3_bucket_name : "${var.project_name}-app-storage-${random_string.bucket_suffix.result}"

  tags = {
    Name = "${var.project_name}-app-storage"
  }
}

resource "random_string" "bucket_suffix" {
  length  = 8
  special = false
  upper   = false
}

resource "aws_s3_bucket_public_access_block" "app_storage" {
  bucket = aws_s3_bucket.app_storage.id

  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

resource "aws_s3_bucket_versioning" "app_storage" {
  bucket = aws_s3_bucket.app_storage.id
  versioning_configuration {
    status = "Enabled"
  }
}

resource "aws_s3_bucket_server_side_encryption_configuration" "app_storage" {
  bucket = aws_s3_bucket.app_storage.id

  rule {
    apply_server_side_encryption_by_default {
      sse_algorithm = "AES256"
    }
  }
}

resource "aws_s3_bucket_cors_configuration" "app_storage" {
  bucket = aws_s3_bucket.app_storage.id

  cors_rule {
    allowed_headers = ["*"]
    allowed_methods = ["GET", "PUT", "POST", "DELETE", "HEAD"]
    allowed_origins = [
      "https://backend.cashtics.com",
      "https://cashtics.com",
      "https://www.cashtics.com",
      "http://localhost:3000",
      "http://localhost:8000"
    ]
    expose_headers  = ["ETag", "x-amz-meta-custom-header"]
    max_age_seconds = 3000
  }
}

# S3 Bucket for Beanstalk Application Versions
resource "aws_s3_bucket" "beanstalk_versions" {
  bucket = "${var.project_name}-beanstalk-versions-${random_string.bucket_suffix.result}"

  tags = {
    Name = "${var.project_name}-beanstalk-versions"
  }
}

resource "aws_s3_bucket_public_access_block" "beanstalk_versions" {
  bucket = aws_s3_bucket.beanstalk_versions.id

  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

resource "aws_s3_bucket_versioning" "beanstalk_versions" {
  bucket = aws_s3_bucket.beanstalk_versions.id
  versioning_configuration {
    status = "Enabled"
  }
}

# ElastiCache Redis - DISABLED (using sidecar Redis instead)
# resource "aws_elasticache_subnet_group" "main" {
#   name       = "${var.project_name}-cache-subnet"
#   subnet_ids = aws_subnet.private[*].id

#   tags = {
#     Name = "${var.project_name}-cache-subnet"
#   }
# }

# resource "aws_security_group" "elasticache" {
#   name        = "${var.project_name}-elasticache-sg"
#   description = "Security group for ElastiCache"
#   vpc_id      = aws_vpc.main.id

#   ingress {
#     description     = "Redis from Beanstalk"
#     from_port       = 6379
#     to_port         = 6379
#     protocol        = "tcp"
#     security_groups = [aws_security_group.beanstalk.id]
#   }

#   egress {
#     from_port   = 0
#     to_port     = 0
#     protocol    = "-1"
#     cidr_blocks = ["0.0.0.0/0"]
#   }

#   tags = {
#     Name = "${var.project_name}-elasticache-sg"
#   }
# }

# resource "aws_elasticache_replication_group" "main" {
#   replication_group_id       = "${var.project_name}-redis"
#   description                = "Redis cluster for ${var.project_name}"

#   node_type                  = "cache.t3.micro"
#   port                       = 6379
#   parameter_group_name       = "default.redis7"

#   num_cache_clusters         = 2
#   automatic_failover_enabled = true
#   multi_az_enabled          = true

#   subnet_group_name = aws_elasticache_subnet_group.main.name
#   security_group_ids = [aws_security_group.elasticache.id]

#   at_rest_encryption_enabled = true
#   transit_encryption_enabled = true

#   tags = {
#     Name = "${var.project_name}-redis"
#   }
# }
