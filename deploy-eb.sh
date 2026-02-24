#!/bin/bash

# EB CLI deployment script for cashtics

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${GREEN}Starting EB CLI deployment...${NC}"

# Check if required tools are installed
command -v eb >/dev/null 2>&1 || { echo -e "${RED}EB CLI is required but not installed. Aborting.${NC}" >&2; exit 1; }
command -v docker >/dev/null 2>&1 || { echo -e "${RED}Docker is required but not installed. Aborting.${NC}" >&2; exit 1; }

# Check if infrastructure outputs exist
if [ ! -f "infrastructure-outputs.json" ]; then
    echo -e "${RED}Infrastructure outputs not found. Please run './deploy-infra.sh' first.${NC}"
    exit 1
fi

# Load infrastructure configuration
echo -e "${GREEN}Loading infrastructure configuration...${NC}"
PROJECT_NAME=$(jq -r '.project_name' infrastructure-outputs.json)
AWS_REGION=$(jq -r '.aws_region' infrastructure-outputs.json)
ECR_REPOSITORY_URL=$(jq -r '.ecr_repository_url' infrastructure-outputs.json)

# Configuration
VERSION_TAG="v$(date +%Y%m%d-%H%M%S)"
DOCKER_IMAGE_NAME="$PROJECT_NAME-app"

echo -e "${GREEN}Building and pushing Docker image...${NC}"

# Build Docker image
echo -e "${YELLOW}Building Docker image for production...${NC}"
cp .env.production .env.docker || {
    echo -e "${RED}Failed to copy .env.production to .env.docker${NC}"
    exit 1
}

# Check if buildx is available and use it, otherwise fallback to regular docker build
if docker buildx version >/dev/null 2>&1; then
    echo -e "${YELLOW}Using Docker Buildx for multi-platform build...${NC}"
    docker buildx build  --file Dockerfile --build-arg TARGETARCH=amd64 --platform=linux/amd64 --load -t $DOCKER_IMAGE_NAME:$VERSION_TAG . || {
        echo -e "${RED}Docker buildx build failed${NC}"
        exit 1
    }
else
    echo -e "${YELLOW}Docker Buildx not available, using regular docker build...${NC}"
    docker build --platform linux/amd64 -t $DOCKER_IMAGE_NAME:$VERSION_TAG . || {
        echo -e "${RED}Docker build failed${NC}"
        exit 1
    }
fi

# Tag for ECR (only use specific version tag, not latest)
docker tag $DOCKER_IMAGE_NAME:$VERSION_TAG $ECR_REPOSITORY_URL:$VERSION_TAG

# Login to ECR
echo -e "${YELLOW}Logging into ECR...${NC}"
aws ecr get-login-password --region $AWS_REGION | docker login --username AWS --password-stdin $ECR_REPOSITORY_URL

# Push to ECR (only push specific version tag)
echo -e "${YELLOW}Pushing Docker image to ECR...${NC}"
docker push $ECR_REPOSITORY_URL:$VERSION_TAG

# Update Dockerrun.aws.json with new image tag (only for app container)
echo -e "${YELLOW}Updating Dockerrun.aws.json with new image...${NC}"
# Use a more specific pattern that targets only the app container's image
sed '/\"name\": \"app\"/,/}/ s|\"image\": \"663789293030.dkr.ecr.eu-west-1.amazonaws.com/cashtics-app:[^\"]*\"|\"image\": \"'$ECR_REPOSITORY_URL':'$VERSION_TAG'\"|g' Dockerrun.aws.json > Dockerrun.aws.json.tmp
mv Dockerrun.aws.json.tmp Dockerrun.aws.json

# Update docker-compose.yml with new image tag
echo -e "${YELLOW}Updating docker-compose.yml with new image...${NC}"
sed 's|^    image: 663789293030.dkr.ecr.eu-west-1.amazonaws.com/cashtics-app:.*|    image: '$ECR_REPOSITORY_URL':'$VERSION_TAG'|' docker-compose.yml > docker-compose.yml.tmp
mv docker-compose.yml.tmp docker-compose.yml

# Update log group region in Dockerrun.aws.json
sed "s|\"awslogs-region\": \"[^\"]*\"|\"awslogs-region\": \"$AWS_REGION\"|g" Dockerrun.aws.json > Dockerrun.aws.json.tmp
mv Dockerrun.aws.json.tmp Dockerrun.aws.json
git add Dockerrun.aws.json docker-compose.yml
echo -e "${GREEN}Updated Dockerrun.aws.json with image: $ECR_REPOSITORY_URL:$VERSION_TAG${NC}"
echo -e "${GREEN}Updated docker-compose.yml with image: $ECR_REPOSITORY_URL:$VERSION_TAG${NC}"

# Deploy using EB CLI
echo -e "${YELLOW}Deploying to Elastic Beanstalk using EB CLI...${NC}"
eb deploy --staged || {
    echo -e "${RED}EB deployment failed${NC}"
    exit 1
}

echo -e "${GREEN}Application deployed successfully!${NC}"
echo -e "${GREEN}Environment URL: $(eb status --verbose | grep 'CNAME' | awk '{print $2}')${NC}"

# Cleanup
rm -f .env.docker

echo -e "${GREEN}Deployment completed successfully!${NC}"
